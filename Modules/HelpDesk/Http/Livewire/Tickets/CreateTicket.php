<?php

namespace Modules\HelpDesk\Http\Livewire\Tickets;

use Livewire\Component;
use Modules\HelpDesk\Entities\Ticket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;
use Modules\HelpDesk\Services\CreateTicketService;

class CreateTicket extends Component
{
    use WithFileUploads;

    public $subcategories = [];
    public $hidden = false;
    public $ticket_files = [];
    public Ticket $saving;

    protected function rules(): array
    {
        return [
            'saving.category_id' => ['required', 'integer', 'exists:ticket_categories,id'],
            'saving.sub_category_id' => [
                'required',
                'integer',
                Rule::exists('ticket_sub_categories', 'id')
                    ->where('ticket_category_id', $this->saving->category_id),
            ],
            'saving.title' => ['required', 'string', 'max:191'],
            'saving.description' => ['nullable', 'string', 'max:2000'],
            'saving.requester_id' => ['required', 'integer', 'exists:users,id'],
            'ticket_files' => ['nullable', 'array'],
            'ticket_files.*' => ['file', 'max:4096'],
        ];
    }


    public function mount()
    {
        $this->saving = new Ticket();
    }

    public function save(CreateTicketService $ticketService)
    {
        $this->validate();
        $ticketService->createByStaff([
            'title' => $this->saving->title,
            'description' => $this->saving->description,
            'requester_id' => $this->saving->requester_id,
            'category_id' => $this->saving->category_id,
            'sub_category_id' => $this->saving->sub_category_id,
        ], Auth::user(), $this->ticket_files);

        return to_route('helpdesk.dashboard')
            ->with('message', 'Chamado criado com sucesso!');
    }

    public function render(TicketRepositoryInterface $ticketRepository)
    {
        if (!empty($this->saving->category_id)) {
            $this->subcategories = $ticketRepository->getSubCategories(
                (int) $this->saving->category_id
            );
        }

        return view('helpdesk::livewire.tickets.create-ticket', [
            'categories' => $ticketRepository->getCategories(),
            'requesters' => $ticketRepository->getRequesters(),
        ]);
    }
}
