<?php

namespace Modules\HelpDesk\Services;

use App\Events\TicketCreated;
use App\Models\User;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Notifications\NotifyTicketCreated;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;
use RuntimeException;
use Throwable;

class CreateTicketService
{
    private const OPEN_STATUS_ID = 1;
    private const PAUSED_STATUS_ID = 3;

    public function __construct(
        private TicketRepositoryInterface $ticketRepository,
        private AuditLogService $auditLog
    ) {
    }

    public function createForRequester(
        array $data,
        User $requester,
        array $files = []
    ): Ticket {
        return $this->create(
            $data,
            $requester,
            $requester->id,
            $files,
            true
        );
    }

    public function createByStaff(
        array $data,
        User $staff,
        array $files = []
    ): Ticket {
        return $this->create(
            $data,
            $staff,
            (int) $data['requester_id'],
            $files,
            false
        );
    }

    private function create(
        array $data,
        User $actor,
        int $requesterId,
        array $files,
        bool $openedByRequester
    ): Ticket {
        $openedAt = Carbon::now();
        $outsideServiceHours = $openedByRequester
            && $this->isOutsideServiceHours($openedAt);
        $storedPaths = [];

        try {
            $ticket = $this->ticketRepository->transaction(
                function () use (
                    $actor,
                    $data,
                    $files,
                    $openedAt,
                    $outsideServiceHours,
                    $openedByRequester,
                    $requesterId,
                    &$storedPaths
                ) {
                    return $this->createTicketInsideTransaction(
                        $data,
                        $actor,
                        $requesterId,
                        $files,
                        $openedAt,
                        $outsideServiceHours,
                        $openedByRequester,
                        $storedPaths
                    );
                }
            );
        } catch (Throwable $exception) {
            $this->recordCreationFailure($actor, $data, $exception);
            $this->removeStoredFiles($storedPaths, $exception);

            throw $exception;
        }

        $this->dispatchCreationNotifications($actor, $ticket);

        return $ticket;
    }

    private function createTicketInsideTransaction(
        array $data,
        User $actor,
        int $requesterId,
        array $files,
        Carbon $openedAt,
        bool $outsideServiceHours,
        bool $openedByRequester,
        array &$storedPaths
    ): Ticket {
        $ticket = $this->persistTicket(
            $data,
            $requesterId,
            $openedAt,
            $outsideServiceHours
        );

        $this->createOutsideHoursPause(
            $ticket,
            $actor,
            $openedAt,
            $outsideServiceHours
        );
        $this->createInitialMessage(
            $ticket,
            $actor,
            $data,
            $openedByRequester
        );
        $this->storeAttachments($ticket, $actor, $files, $storedPaths);
        $this->recordCreation($ticket, $actor);

        return $ticket;
    }

    private function persistTicket(
        array $data,
        int $requesterId,
        Carbon $openedAt,
        bool $outsideServiceHours
    ): Ticket {
        return $this->ticketRepository->createTicket([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'requester_id' => $requesterId,
            'ticket_open' => $openedAt,
            'status_id' => $outsideServiceHours
                ? self::PAUSED_STATUS_ID
                : self::OPEN_STATUS_ID,
            'category_id' => $data['category_id'],
            'sub_category_id' => $data['sub_category_id'],
        ]);
    }

    private function createOutsideHoursPause(
        Ticket $ticket,
        User $actor,
        Carbon $openedAt,
        bool $outsideServiceHours
    ): void {
        if (!$outsideServiceHours) {
            return;
        }

        $message = $this->ticketRepository->createMessage([
            'message' => 'Chamado aberto fora do horário de atendimento.',
            'user_id' => $actor->id,
            'ticket_id' => $ticket->id,
            'read' => 0,
        ]);

        $this->ticketRepository->createPause([
            'start_pause' => $openedAt,
            'ticket_id' => $ticket->id,
            'user_id' => $actor->id,
            'ticket_message_id' => $message->id,
        ]);
    }

    private function createInitialMessage(
        Ticket $ticket,
        User $actor,
        array $data,
        bool $openedByRequester
    ): void {
        if (!$openedByRequester || empty($data['description'])) {
            return;
        }

        $this->ticketRepository->createMessage([
            'message' => $data['description'],
            'user_id' => $actor->id,
            'ticket_id' => $ticket->id,
            'read' => 0,
        ]);
    }

    private function storeAttachments(
        Ticket $ticket,
        User $actor,
        array $files,
        array &$storedPaths
    ): void {
        foreach ($files as $file) {
            if (!$file instanceof UploadedFile) {
                throw new RuntimeException('Anexo de chamado inválido.');
            }

            $path = $file->store(
                'storage/helpdesk/' . $ticket->id,
                'my_files'
            );

            if (!$path) {
                throw new RuntimeException(
                    'Não foi possível armazenar o anexo do chamado.'
                );
            }

            $storedPaths[] = $path;

            $this->ticketRepository->createFile([
                'url' => $path,
                'ticket_id' => $ticket->id,
                'user_id' => $actor->id,
            ]);
        }
    }

    private function recordCreation(Ticket $ticket, User $actor): void
    {
        $this->auditLog->recordCoreLog(
            'helpdesk_tickets',
            'created',
            Ticket::class,
            (string) $ticket->id,
            null,
            [
                'title' => $ticket->title,
                'requester_id' => $ticket->requester_id,
                'status_id' => $ticket->status_id,
                'category_id' => $ticket->category_id,
                'sub_category_id' => $ticket->sub_category_id,
                'ticket_open' => (string) $ticket->ticket_open,
            ],
            (int) $actor->id
        );
    }

    private function removeStoredFiles(
        array $storedPaths,
        Throwable $exception
    ): void {
        if (!$storedPaths) {
            return;
        }

        if (!Storage::disk('my_files')->delete($storedPaths)) {
            report(new RuntimeException(
                'Não foi possível remover os anexos do chamado após a falha.',
                0,
                $exception
            ));
        }
    }

    private function dispatchCreationNotifications(
        User $actor,
        Ticket $ticket
    ): void {
        TicketCreated::dispatch($actor, $ticket);
        Notification::send(
            $this->ticketRepository->getSupportUsers(),
            new NotifyTicketCreated($actor, $ticket)
        );
    }

    private function recordCreationFailure(
        User $actor,
        array $data,
        Throwable $exception
    ): void {
        try {
            $this->auditLog->recordCoreLog(
                'helpdesk_tickets',
                'creation_failed',
                Ticket::class,
                'pending',
                null,
                [
                    'requester_id' => $data['requester_id'] ?? $actor->id,
                    'category_id' => $data['category_id'] ?? null,
                    'sub_category_id' => $data['sub_category_id'] ?? null,
                    'exception_type' => get_class($exception),
                ],
                (int) $actor->id
            );
        } catch (Throwable $auditException) {
            report($auditException);
        }
    }

    private function isOutsideServiceHours(Carbon $dateTime): bool
    {
        $time = (int) $dateTime->format('Hi');

        return $dateTime->isWeekend()
            || $time < 700
            || $time > 1800
            || ($time > 1200 && $time < 1300);
    }
}
