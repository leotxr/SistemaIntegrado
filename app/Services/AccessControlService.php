<?php

namespace App\Services;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlService
{
    public function __construct(
        private AccessControlRepositoryInterface $accessControl
    ) {
    }

    public function createRole(string $name): Role
    {
        return $this->accessControl->createRole(['name' => $name]);
    }

    public function createPermission(string $name): Permission
    {
        return $this->accessControl->createPermission(['name' => $name]);
    }

    public function assignPermission(int $roleId, int $permissionId): void
    {
        $this->accessControl->assignPermission(
            $this->accessControl->findRoleOrFail($roleId),
            $this->accessControl->findPermissionOrFail($permissionId)
        );
    }

    public function revokePermission(int $roleId, int $permissionId): void
    {
        $this->accessControl->revokePermission(
            $this->accessControl->findRoleOrFail($roleId),
            $this->accessControl->findPermissionOrFail($permissionId)
        );
    }
}
