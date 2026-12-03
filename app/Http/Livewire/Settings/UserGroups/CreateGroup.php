<?php

namespace App\Http\Livewire\Settings\UserGroups;

use App\Services\UserGroupService;
use Livewire\Component;

class CreateGroup extends Component
{
    public $name = '';
    public $description = '';

    protected $rules = [
        'name' => ['required', 'string', 'max:255', 'unique:user_groups,name'],
        'description' => ['nullable', 'string', 'max:255'],
    ];

    public function save(UserGroupService $groups)
    {
        $this->authorizeManagement();

        $data = $this->validate();
        $data['description'] = $data['description'] ?: '';

        $groups->create($data);
        $this->reset(['name', 'description']);
        $this->emit('user-group-created');
    }

    public function render()
    {
        $this->authorizeManagement();

        return view('livewire.settings.user-groups.create-group');
    }

    private function authorizeManagement(): void
    {
        $user = auth()->user();

        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'admin', 'ti']), 403);
    }
}
