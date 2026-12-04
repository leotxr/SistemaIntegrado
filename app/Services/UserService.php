<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class UserService
{
    private const AUDIT_FIELDS = ['name', 'lastname', 'username', 'email', 'user_group_id'];

    public function __construct(
        private UserRepositoryInterface $users,
        private AuditLogService $audit
    ) {}

    public function create(array $data, ?UploadedFile $photo = null): User
    {
        return $this->transactionWithFileCleanup(function (array &$storedFiles) use ($data, $photo) {
            $role = $data['role'] ?? null;
            unset($data['role']);

            $data['password'] = Hash::make($data['password']);
            $user = $this->users->create($data);

            if ($role) {
                $this->assignRole($user, $role);
            }

            if ($photo) {
                $this->updateProfilePhoto($user, $photo, $storedFiles);
            }

            $values = $this->auditValues($user);
            if ($photo) {
                $values['profile_img'] = '[arquivo definido]';
            }
            $this->audit->recordCoreLog('users', 'created', User::class, (string) $user->id, null, $values);

            return $user;
        });
    }

    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $data['password'] = Hash::make($data['password']);
            $user = $this->users->create($data);
            $this->assignPermission($user, 'user');

            return $user;
        });
    }

    public function update(
        User $user,
        array $data,
        ?UploadedFile $profileImage = null,
        ?UploadedFile $signature = null
    ): User {
        return $this->transactionWithFileCleanup(function (array &$storedFiles) use ($user, $data, $profileImage, $signature) {
            $before = $this->auditValues($user);
            $hadProfileImage = ! empty($user->profile_img);
            $hadSignature = ! empty($user->signature);
            $user = $this->users->update($user, $data);

            if ($profileImage) {
                $this->updateProfilePhoto($user, $profileImage, $storedFiles);
            }

            if ($signature) {
                $user->signature = $this->storeUserFile(
                    $signature,
                    "storage/user_docs/{$user->id}/signature",
                    $storedFiles
                );
                $user->save();
            }

            $user->refresh();
            $after = $this->auditValues($user);
            $oldValues = [];
            $newValues = [];
            foreach ($before as $field => $value) {
                if ($value !== $after[$field]) {
                    $oldValues[$field] = $value;
                    $newValues[$field] = $after[$field];
                }
            }
            if ($profileImage) {
                $oldValues['profile_img'] = $hadProfileImage ? '[arquivo anterior]' : null;
                $newValues['profile_img'] = '[arquivo atualizado]';
            }
            if ($signature) {
                $oldValues['signature'] = $hadSignature ? '[arquivo anterior]' : null;
                $newValues['signature'] = '[arquivo atualizado]';
            }
            if ($newValues) {
                $this->audit->recordCoreLog('users', 'updated', User::class, (string) $user->id, $oldValues, $newValues);
            }

            return $user;
        });
    }

    public function assignRole(User $user, string $role): void
    {
        $this->changeAccess($user, 'user_roles', 'role', true, fn () => $this->users->assignRole($user, $role));
    }

    public function removeRole(User $user, string $role): void
    {
        $this->changeAccess($user, 'user_roles', 'role', false, fn () => $this->users->removeRole($user, $role));
    }

    public function assignPermission(User $user, string $permission): void
    {
        $this->changeAccess($user, 'user_permissions', 'permission', true,
            fn () => $this->users->assignPermission($user, $permission));
    }

    public function revokePermission(User $user, string $permission): void
    {
        $this->changeAccess($user, 'user_permissions', 'permission', false,
            fn () => $this->users->revokePermission($user, $permission));
    }

    private function changeAccess(User $user, string $category, string $key, bool $assign, callable $operation): void
    {
        DB::transaction(function () use ($user, $category, $key, $assign, $operation) {
            $changed = $operation();
            if ($changed !== null) {
                $values = [$key => $changed];
                $this->audit->recordCoreLog(
                    $category,
                    $assign ? 'assigned' : 'revoked',
                    User::class,
                    (string) $user->id,
                    $assign ? null : $values,
                    $assign ? $values : null
                );
            }
        });
    }

    public function updateGroup(User $user, int $groupId): void
    {
        DB::transaction(function () use ($user, $groupId) {
            $previousGroupId = $user->user_group_id;
            $user = $this->users->update($user, ['user_group_id' => $groupId]);

            if ((string) $previousGroupId !== (string) $user->user_group_id) {
                $this->audit->recordCoreLog(
                    'users',
                    'updated',
                    User::class,
                    (string) $user->id,
                    ['user_group_id' => $previousGroupId],
                    ['user_group_id' => $user->user_group_id]
                );
            }
        });
    }

    public function updatePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $this->users->update($user, ['password' => Hash::make($password)]);
            $this->audit->recordCoreLog('users', 'password_updated', User::class, (string) $user->id);
        });
    }

    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            $values = $this->auditValues($user);
            $this->users->delete($user);
            $this->audit->recordCoreLog('users', 'deleted', User::class, (string) $user->id, $values);
        });
    }

    private function auditValues(User $user): array
    {
        return Arr::only($user->getAttributes(), self::AUDIT_FIELDS);
    }

    private function updateProfilePhoto(User $user, UploadedFile $photo, array &$storedFiles): void
    {
        $user->profile_img = $this->storeUserFile(
            $photo,
            "storage/user_docs/{$user->id}/profile_photo",
            $storedFiles
        );
        $user->save();
    }

    private function storeUserFile(UploadedFile $file, string $directory, array &$storedFiles): string
    {
        $path = $file->store($directory, ['disk' => 'my_files']);
        if ($path === false) {
            throw new RuntimeException('Falha ao armazenar arquivo do usuário.');
        }

        $storedFiles[] = $path;

        return $path;
    }

    private function transactionWithFileCleanup(callable $operation): User
    {
        $storedFiles = [];

        try {
            return DB::transaction(function () use ($operation, &$storedFiles) {
                return $operation($storedFiles);
            });
        } catch (Throwable $exception) {
            foreach ($storedFiles as $path) {
                try {
                    if (! Storage::disk('my_files')->delete($path)) {
                        throw new RuntimeException("Falha ao remover arquivo após rollback: {$path}");
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }
            }

            throw $exception;
        }
    }
}
