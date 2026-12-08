<?php

namespace Modules\HelpDesk\Repositories\Contracts;

use Closure;
use Illuminate\Support\Collection;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Entities\TicketFile;
use Modules\HelpDesk\Entities\TicketMessage;
use Modules\HelpDesk\Entities\TicketPause;

interface TicketRepositoryInterface
{
    public function transaction(Closure $callback);

    public function createTicket(array $data): Ticket;

    public function createMessage(array $data): TicketMessage;

    public function createFile(array $data): TicketFile;

    public function createPause(array $data): TicketPause;

    public function getFilePaths(Ticket $ticket): array;

    public function deleteFiles(Ticket $ticket): int;

    public function deleteTicket(Ticket $ticket): bool;

    public function getCategories(): Collection;

    public function getSubCategories(int $categoryId): Collection;

    public function getRequesters(): Collection;

    public function getSupportUsers(): Collection;
}
