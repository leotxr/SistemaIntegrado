<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function __construct(
        private UserRepositoryInterface $users
    ) {
    }

    public function create(array $data, ?UploadedFile $photo = null): User
    {
        return DB::transaction(function () use ($data, $photo) {
            $role = $data['role'] ?? null;
            unset($data['role']);

            $data['password'] = Hash::make($data['password']);
            $user = $this->users->create($data);

            if ($role) {
                $user->assignRole($role);
            }

            if ($photo) {
                $this->updateProfilePhoto($user, $photo);
            }

            return $user;
        });
    }

    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $data['password'] = Hash::make($data['password']);
            $user = $this->users->create($data);
            $user->givePermissionTo('user');

            return $user;
        });
    }

    public function update(
        User $user,
        array $data,
        ?UploadedFile $profileImage = null,
        ?UploadedFile $signature = null
    ): User {
        return DB::transaction(function () use ($user, $data, $profileImage, $signature) {
            $user = $this->users->update($user, $data);

            if ($profileImage) {
                $this->updateProfilePhoto($user, $profileImage);
            }

            if ($signature) {
                $user->signature = $signature->store(
                    "storage/user_docs/{$user->id}/signature",
                    ['disk' => 'my_files']
                );
                $user->save();
            }

            return $user->refresh();
        });
    }

    public function assignRole(User $user, string $role): void
    {
        $user->assignRole($role);
    }

    public function removeRole(User $user, string $role): void
    {
        $user->removeRole($role);
    }

    public function assignPermission(User $user, string $permission): void
    {
        $user->givePermissionTo($permission);
    }

    public function revokePermission(User $user, string $permission): void
    {
        $user->revokePermissionTo($permission);
    }

    public function updateGroup(User $user, int $groupId): void
    {
        $this->users->update($user, ['user_group_id' => $groupId]);
    }

    public function updatePassword(User $user, string $password): void
    {
        $this->users->update($user, ['password' => Hash::make($password)]);
    }

    public function delete(User $user): void
    {
        $this->users->delete($user);
    }

    private function updateProfilePhoto(User $user, UploadedFile $photo): void
    {
        $user->profile_img = $photo->store(
            "storage/user_docs/{$user->id}/profile_photo",
            ['disk' => 'my_files']
        );
        $user->save();
    }
}
