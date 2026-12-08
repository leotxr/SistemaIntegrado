<?php

namespace Modules\HelpDesk\Http\Livewire\Tickets\Crud;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Services\DeleteTicketService;

class DeleteTicket extends Component
{

    public $modalDelete = false;
    public $subcategories;
    public $colors = ['black', '#f97316', '#22c55e', '#eab308', '#3b82f6'];
    public Ticket $deleting;

    protected $listeners = [
        'TicketDelete' => 'openDeleteTicket'
    ];

    public function openDeleteTicket(Ticket $ticket)
    {
        $this->modalDelete = true;
        $this->deleting = $ticket;
    }

    public function delete(DeleteTicketService $deleteTicketService)
    {
        $deleteTicketService->delete($this->deleting, Auth::user());

        return redirect()->route('helpdesk.index');
    }

    public function render()
    {
        return view('helpdesk::livewire.tickets.crud.delete-ticket');
    }
}
