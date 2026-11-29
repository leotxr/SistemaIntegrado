<?php

namespace App\Http\Livewire;

use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Repositories\Contracts\UserGroupRepositoryInterface;
use Livewire\Component;

class CreateUserForm extends Component
{
    public $groups;
    public $permissions;
    public $roles;

    public function mount(
        UserGroupRepositoryInterface $groups,
        AccessControlRepositoryInterface $accessControl
    )
    {
        $this->groups = $groups->allForSelection();
        $this->permissions = $accessControl->allPermissions();
        $this->roles = $accessControl->allRoles();
    }
    public function render()
    {
        return view('livewire.create-user-form');
    }
}
