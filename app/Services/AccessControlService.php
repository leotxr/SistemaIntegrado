<?php

namespace App\Services;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AccessControlService
{
    public function __construct(
        private AccessControlRepositoryInterface $accessControl,
        private AuditLogService $audit
    ) {
    }

    public function createRole(string $name): Role
    {
        return DB::transaction(function () use ($name) {
            $role = $this->accessControl->createRole(['name' => $name]);
            $this->audit->recordCoreLog('roles', 'created', Role::class, (string) $role->id, null,
                $role->only(['name', 'guard_name']));

            return $role;
        });
    }

    public function createPermission(string $name): Permission
    {
        return DB::transaction(function () use ($name) {
            $permission = $this->accessControl->createPermission(['name' => $name]);
            $this->audit->recordCoreLog('permissions', 'created', Permission::class, (string) $permission->id, null,
                $permission->only(['name', 'guard_name']));

            return $permission;
        });
    }

    public function assignPermission(int $roleId, int $permissionId): void
    {
        $this->changePermission($roleId, $permissionId, true);
    }

    public function revokePermission(int $roleId, int $permissionId): void
    {
        $this->changePermission($roleId, $permissionId, false);
    }

    private function changePermission(int $roleId, int $permissionId, bool $assign): void
    {
        DB::transaction(function () use ($roleId, $permissionId, $assign) {
            $role = $this->accessControl->findRoleForUpdateOrFail($roleId);
            $permission = $this->accessControl->findPermissionOrFail($permissionId);
            $before = $this->accessControl->roleHasPermission($role, $permission);

            if ($assign) {
                $this->accessControl->assignPermission($role, $permission);
            } else {
                $this->accessControl->revokePermission($role, $permission);
            }

            $after = $this->accessControl->roleHasPermission($role, $permission);
            if ($before !== $after) {
                $values = ['permission' => $permission->only(['id', 'name', 'guard_name'])];
                $this->audit->recordCoreLog(
                    'role_permissions',
                    $after ? 'assigned' : 'revoked',
                    Role::class,
                    (string) $role->id,
                    $before ? $values : null,
                    $after ? $values : null
                );
            }
        });
    }
}
