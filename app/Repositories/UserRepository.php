<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository implements UserRepositoryInterface
{
    public function paginate(string $search, int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->select(['id', 'name', 'lastname', 'username'])
            ->with('roles:id,name')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('lastname', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findOrFail(int $id): User
    {
        return User::with(['relUserGroup:id,name', 'roles:id,name', 'permissions:id,name'])
            ->findOrFail($id);
    }

    public function create(array $data): User
    {
        return User::create($data);
    }

    public function update(User $user, array $data): User
    {
        $user->fill($data)->save();

        return $user->refresh();
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    public function assignRole(User $user, string $role): ?array
    {
        return $this->changeAccess($user, 'roles', true, fn () => $user->assignRole($role));
    }

    public function removeRole(User $user, string $role): ?array
    {
        return $this->changeAccess($user, 'roles', false, fn () => $user->removeRole($role));
    }

    public function assignPermission(User $user, string $permission): ?array
    {
        return $this->changeAccess($user, 'permissions', true, fn () => $user->givePermissionTo($permission));
    }

    public function revokePermission(User $user, string $permission): ?array
    {
        return $this->changeAccess($user, 'permissions', false, fn () => $user->revokePermissionTo($permission));
    }

    private function changeAccess(User $user, string $relation, bool $assign, callable $operation): ?array
    {
        User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
        $before = $user->{$relation}()->get()->keyBy('id');

        try {
            $operation();
            $after = $user->{$relation}()->get()->keyBy('id');
            $changed = $assign ? $after->diffKeys($before)->first() : $before->diffKeys($after)->first();

            return $changed ? $changed->only(['id', 'name', 'guard_name']) : null;
        } finally {
            $user->unsetRelation($relation);
        }
    }
}
