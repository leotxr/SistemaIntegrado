<?php

namespace App\Http\Livewire\Settings\Roles;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Services\AccessControlService;
use Livewire\Component;

class RoleHasPermission extends Component
{
    public $selectedRole;
    public $selectedPermission;

    public function mount(AccessControlRepositoryInterface $accessControl): void
    {
        $this->authorizeManagement();
        $this->selectedRole = optional($accessControl->allRoles()->first())->id;
    }

    public function save(AccessControlService $accessControl)
    {
        $this->authorizeManagement();

        $this->validate([
            'selectedRole' => ['required', 'integer', 'exists:roles,id'],
            'selectedPermission' => ['required', 'integer', 'exists:permissions,id'],
        ]);

        $accessControl->assignPermission(
            (int) $this->selectedRole,
            (int) $this->selectedPermission
        );
    }

    public function revoke(int $permissionId, AccessControlService $accessControl)
    {
        $this->authorizeManagement();

        $accessControl->revokePermission((int) $this->selectedRole, $permissionId);
    }

    public function render(AccessControlRepositoryInterface $accessControl)
    {
        $this->authorizeManagement();

        return view('livewire.settings.roles.role-has-permission', [
            'roles' => $accessControl->allRoles(),
            'permissions' => $accessControl->allPermissions(),
            'rolePermissions' => $this->selectedRole
                ? $accessControl->findRoleOrFail((int) $this->selectedRole)
                : null,
        ]);
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'admin', 'ti']), 403);
    }
}
