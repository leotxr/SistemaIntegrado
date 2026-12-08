<?php

namespace Modules\HelpDesk\Services;

use App\Events\TicketDeleted;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\Storage;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;
use RuntimeException;

class DeleteTicketService
{
    public function __construct(
        private TicketRepositoryInterface $ticketRepository,
        private AuditLogService $auditLog
    ) {
    }

    public function delete(Ticket $ticket, User $actor): void
    {
        $filePaths = [];

        $this->ticketRepository->transaction(function () use (
            $ticket,
            $actor,
            &$filePaths
        ) {
            $filePaths = $this->ticketRepository->getFilePaths($ticket);
            $this->ticketRepository->deleteFiles($ticket);

            if (!$this->ticketRepository->deleteTicket($ticket)) {
                throw new RuntimeException('Não foi possível excluir o chamado.');
            }

            $this->recordDeletion($ticket, $actor, count($filePaths));
        });

        $this->removeStoredFiles($filePaths);
        TicketDeleted::dispatch();
    }

    private function recordDeletion(
        Ticket $ticket,
        User $actor,
        int $fileCount
    ): void {
        $this->auditLog->recordCoreLog(
            'helpdesk_tickets',
            'deleted',
            Ticket::class,
            (string) $ticket->id,
            [
                'title' => $ticket->title,
                'requester_id' => $ticket->requester_id,
                'status_id' => $ticket->status_id,
                'file_count' => $fileCount,
            ],
            null,
            (int) $actor->id
        );
    }

    private function removeStoredFiles(array $filePaths): void
    {
        if (!$filePaths) {
            return;
        }

        if (!Storage::disk('my_files')->delete($filePaths)) {
            report(new RuntimeException(
                'O chamado foi excluído, mas não foi possível remover todos os anexos.'
            ));
        }
    }
}
