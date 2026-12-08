<?php

namespace Modules\HelpDesk\Http\Livewire\Guest;

use Livewire\Component;
use Modules\HelpDesk\Entities\Ticket;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\WithFileUploads;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;
use Modules\HelpDesk\Services\CreateTicketService;

class FormCreate extends Component
{
    use WithFileUploads;

    public $ticket_files = [];
    public $hidden = false;
    public $category;
    public $subcategories = [];
    public Ticket $saving;
    public $message = '';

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
            'saving.description' => ['required', 'string'],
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
        $ticketService->createForRequester([
            'title' => $this->saving->title,
            'description' => $this->saving->description,
            'category_id' => $this->saving->category_id,
            'sub_category_id' => $this->saving->sub_category_id,
        ], Auth::user(), $this->ticket_files);

        return to_route('helpdesk.guest.index')
            ->with('message', 'Chamado criado com sucesso!');
    }

    public function render(TicketRepositoryInterface $ticketRepository)
    {
        if (!empty($this->saving->category_id)) {
            $this->subcategories = $ticketRepository->getSubCategories(
                (int) $this->saving->category_id
            );
        }

        return view('helpdesk::livewire.guest.form-create', [
            'categories' => $ticketRepository->getCategories(),
        ]);
    }
}
