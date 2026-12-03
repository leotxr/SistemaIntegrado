<?php

namespace App\Http\Livewire\Users\Permissions;

use App\Models\User;
use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Services\UserService;
use Livewire\Component;

class ShowUserPermissions extends Component
{
    public User $user;
    public $modalDetails = false;
    public $modalPermissions = false;
    public $showing_role;
    public $role_permissions;

    public $listeners = [
        'refreshPermissions' => '$refresh'
    ];

    public function mount(User $user)
    {
        $this->user = $user;
    }

    public function showDetails(string $roleName, AccessControlRepositoryInterface $accessControl)
    {
        $this->authorizeManagement();

        $this->showing_role = $accessControl->findRoleByNameOrFail($roleName);
        $this->role_permissions = $this->showing_role->permissions;
        $this->modalDetails = true;
    }

    public function showDirectPermissions()
    {
        $this->modalPermissions = true;
    }

    public function revokeRole(string $roleName, UserService $users)
    {
        $this->authorizeManagement();
        $users->removeRole($this->user, $roleName);
        $this->dispatchBrowserEvent(
            'notify',
            ['type' => 'success', 'message' => 'Cargo removido com sucesso!']
        );
    }

    public function revokePermission(string $permissionName, UserService $users)
    {
        $this->authorizeManagement();
        $users->revokePermission($this->user, $permissionName);
        $this->dispatchBrowserEvent(
            'notify',
            ['type' => 'success', 'message' => 'Permissão removida com sucesso!']
        );
    }

    public function render()
    {
        $this->authorizeManagement();

        return view('livewire.users.permissions.show-user-permissions');
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'admin', 'ti']), 403);
    }
}
