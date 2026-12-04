<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

interface AccessControlRepositoryInterface
{
    public function allRoles(): Collection;

    public function allPermissions(): Collection;

    public function findRoleOrFail(int $id): Role;

    public function findRoleForUpdateOrFail(int $id): Role;

    public function findRoleByNameOrFail(string $name): Role;

    public function findPermissionOrFail(int $id): Permission;

    public function createRole(array $data): Role;

    public function createPermission(array $data): Permission;

    public function roleHasPermission(Role $role, Permission $permission): bool;

    public function assignPermission(Role $role, Permission $permission): void;

    public function revokePermission(Role $role, Permission $permission): void;
}
