<?php

namespace App\Http\Livewire\Users\Permissions;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Services\UserService;
use Livewire\Component;

class AssignPermission extends Component
{

    public $user;
    public $selected_permission;

    public function mount($user)
    {
        $this->user = $user;
    }

    public function save(UserService $users)
    {
        $this->authorizeManagement();
        $this->validate([
            'selected_permission' => ['required', 'string', 'exists:permissions,name'],
        ]);

        $users->assignPermission($this->user, $this->selected_permission);
        $this->dispatchBrowserEvent(
            'notify',
            ['type' => 'success', 'message' => 'Permissão concedida ao usuário!']
        );
        $this->emitUp('refreshPermissions');
    }

    public function render(AccessControlRepositoryInterface $accessControl)
    {
        $this->authorizeManagement();

        return view('livewire.users.permissions.assign-permission', [
            'permissions' => $accessControl->allPermissions(),
        ]);
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'admin', 'ti']), 403);
    }
}
