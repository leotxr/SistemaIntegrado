<?php

namespace App\Repositories;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlRepository implements AccessControlRepositoryInterface
{
    public function allRoles(): Collection
    {
        return Role::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();
    }

    public function allPermissions(): Collection
    {
        return Permission::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();
    }

    public function findRoleOrFail(int $id): Role
    {
        return Role::with('permissions:id,name')->findOrFail($id);
    }

    public function findRoleForUpdateOrFail(int $id): Role
    {
        return Role::query()->lockForUpdate()->findOrFail($id);
    }

    public function findRoleByNameOrFail(string $name): Role
    {
        return Role::query()
            ->with('permissions:id,name')
            ->where('name', $name)
            ->where('guard_name', config('auth.defaults.guard'))
            ->firstOrFail();
    }

    public function findPermissionOrFail(int $id): Permission
    {
        return Permission::findOrFail($id);
    }

    public function createRole(array $data): Role
    {
        return Role::create($data);
    }

    public function createPermission(array $data): Permission
    {
        return Permission::create($data);
    }

    public function roleHasPermission(Role $role, Permission $permission): bool
    {
        return $role->permissions()->whereKey($permission->getKey())->exists();
    }

    public function assignPermission(Role $role, Permission $permission): void
    {
        $role->givePermissionTo($permission);
    }

    public function revokePermission(Role $role, Permission $permission): void
    {
        $role->revokePermissionTo($permission);
    }
}
