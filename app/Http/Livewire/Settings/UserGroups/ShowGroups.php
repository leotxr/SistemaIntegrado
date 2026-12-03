<?php

namespace App\Http\Livewire\Settings\UserGroups;

use App\Repositories\Contracts\UserGroupRepositoryInterface;
use Livewire\Component;

class ShowGroups extends Component
{
    protected $listeners = ['user-group-created' => '$refresh'];

    public function render(UserGroupRepositoryInterface $groups)
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'admin', 'ti']), 403);

        return view('livewire.settings.user-groups.show-groups', [
            'groups' => $groups->allWithUserCount(),
        ]);
    }
}
