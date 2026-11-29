<?php

namespace App\Http\Livewire\Users;

use App\Repositories\Contracts\UserRepositoryInterface;
use Livewire\Component;
use Livewire\WithPagination;

class ShowUsers extends Component
{
    use WithPagination;

    public $search_user = '';

    public function updatingSearchUser(): void
    {
        $this->resetPage();
    }

    public function render(UserRepositoryInterface $users)
    {
        return view('livewire.users.show-users', [
            'users' => $users->paginate($this->search_user)
        ]);
    }
}
