<?php

namespace Modules\HelpDesk\Repositories;

use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Entities\TicketCategory;
use Modules\HelpDesk\Entities\TicketFile;
use Modules\HelpDesk\Entities\TicketMessage;
use Modules\HelpDesk\Entities\TicketPause;
use Modules\HelpDesk\Entities\TicketSubCategory;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;

class TicketRepository implements TicketRepositoryInterface
{
    public function transaction(Closure $callback)
    {
        return DB::transaction($callback);
    }

    public function createTicket(array $data): Ticket
    {
        return Ticket::create($data);
    }

    public function createMessage(array $data): TicketMessage
    {
        return TicketMessage::create($data);
    }

    public function createFile(array $data): TicketFile
    {
        return TicketFile::create($data);
    }

    public function createPause(array $data): TicketPause
    {
        return TicketPause::create($data);
    }

    public function getFilePaths(Ticket $ticket): array
    {
        return $ticket->TicketFiles()
            ->pluck('url')
            ->all();
    }

    public function deleteFiles(Ticket $ticket): int
    {
        return $ticket->TicketFiles()->delete();
    }

    public function deleteTicket(Ticket $ticket): bool
    {
        return (bool) $ticket->delete();
    }

    public function getCategories(): Collection
    {
        return TicketCategory::select('id', 'name')->get();
    }

    public function getSubCategories(int $categoryId): Collection
    {
        return TicketSubCategory::select('id', 'name')
            ->where('ticket_category_id', $categoryId)
            ->get();
    }

    public function getRequesters(): Collection
    {
        return User::permission('abrir chamado')
            ->select('id', 'name', 'lastname')
            ->orderBy('name')
            ->get();
    }

    public function getSupportUsers(): Collection
    {
        return User::select('id', 'name', 'email')
            ->where('user_group_id', 9)
            ->get();
    }
}
