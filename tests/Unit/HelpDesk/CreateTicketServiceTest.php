<?php

use App\Events\TicketCreated;
use App\Models\User;
use App\Services\AuditLogService;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Entities\TicketMessage;
use Modules\HelpDesk\Entities\TicketPause;
use Modules\HelpDesk\Notifications\NotifyTicketCreated;
use Modules\HelpDesk\Repositories\Contracts\TicketRepositoryInterface;
use Modules\HelpDesk\Services\CreateTicketService;
use Tests\TestCase;

uses(TestCase::class);

afterEach(function () {
    Carbon::setTestNow();
});

function helpDeskUser(int $id): User
{
    $user = new User();
    $user->forceFill(['id' => $id]);

    return $user;
}

function helpDeskTicket(int $id = 42): Ticket
{
    $ticket = new Ticket();
    $ticket->forceFill(['id' => $id]);

    return $ticket;
}

function helpDeskAuditLog()
{
    $auditLog = Mockery::mock(AuditLogService::class);
    $auditLog->shouldReceive('recordCoreLog')->zeroOrMoreTimes();

    return $auditLog;
}

it('creates a requester ticket during service hours', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 7, 10, 0, 0));
    Event::fake();
    Notification::fake();

    $requester = helpDeskUser(10);
    $support = helpDeskUser(9);
    $ticket = helpDeskTicket();
    $repository = Mockery::mock(TicketRepositoryInterface::class);
    $repository->shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn ($callback) => $callback());
    $repository->shouldReceive('createTicket')
        ->once()
        ->withArgs(fn (array $data) => $data['requester_id'] === 10
            && $data['status_id'] === 1
            && $data['ticket_open']->equalTo(Carbon::now()))
        ->andReturn($ticket);
    $repository->shouldReceive('createMessage')
        ->once()
        ->withArgs(fn (array $data) => $data['message'] === 'Impressora parada'
            && $data['ticket_id'] === 42
            && $data['user_id'] === 10)
        ->andReturn(new TicketMessage());
    $repository->shouldReceive('createPause')->never();
    $repository->shouldReceive('getSupportUsers')
        ->once()
        ->andReturn(collect([$support]));

    $auditLog = Mockery::mock(AuditLogService::class);
    $auditLog->shouldReceive('recordCoreLog')
        ->once()
        ->withArgs(fn (...$arguments) => $arguments[0] === 'helpdesk_tickets'
            && $arguments[1] === 'created'
            && $arguments[3] === '42'
            && $arguments[6] === 10);

    $created = (new CreateTicketService(
        $repository,
        $auditLog
    ))->createForRequester([
        'title' => 'Impressora',
        'description' => 'Impressora parada',
        'category_id' => 2,
        'sub_category_id' => 3,
    ], $requester);

    expect($created)->toBe($ticket);
    Event::assertDispatched(
        TicketCreated::class,
        fn (TicketCreated $event) => $event->ticket === $ticket
            && $event->user === $requester
    );
    Notification::assertSentTo($support, NotifyTicketCreated::class);
});

it('creates a paused requester ticket outside service hours', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 6, 20, 0, 0));
    Event::fake();
    Notification::fake();

    $requester = helpDeskUser(10);
    $ticket = helpDeskTicket();
    $systemMessage = (new TicketMessage())->forceFill(['id' => 51]);
    $repository = Mockery::mock(TicketRepositoryInterface::class);
    $repository->shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn ($callback) => $callback());
    $repository->shouldReceive('createTicket')
        ->once()
        ->withArgs(fn (array $data) => $data['status_id'] === 3)
        ->andReturn($ticket);
    $repository->shouldReceive('createMessage')
        ->once()
        ->withArgs(fn (array $data) => $data['message'] === 'Impressora parada')
        ->andReturn(new TicketMessage());
    $repository->shouldReceive('createMessage')
        ->once()
        ->withArgs(fn (array $data) => $data['message']
            === 'Chamado aberto fora do horário de atendimento.')
        ->andReturn($systemMessage);
    $repository->shouldReceive('createPause')
        ->once()
        ->withArgs(fn (array $data) => $data['ticket_message_id'] === 51
            && $data['ticket_id'] === 42
            && $data['user_id'] === 10)
        ->andReturn(new TicketPause());
    $repository->shouldReceive('getSupportUsers')
        ->once()
        ->andReturn(collect());

    (new CreateTicketService($repository, helpDeskAuditLog()))->createForRequester([
        'title' => 'Impressora',
        'description' => 'Impressora parada',
        'category_id' => 2,
        'sub_category_id' => 3,
    ], $requester);
});

it('keeps staff-created tickets open outside service hours', function () {
    Carbon::setTestNow(Carbon::create(2026, 12, 6, 20, 0, 0));
    Event::fake();
    Notification::fake();

    $staff = helpDeskUser(7);
    $ticket = helpDeskTicket();
    $repository = Mockery::mock(TicketRepositoryInterface::class);
    $repository->shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn ($callback) => $callback());
    $repository->shouldReceive('createTicket')
        ->once()
        ->withArgs(fn (array $data) => $data['status_id'] === 1
            && $data['requester_id'] === 10)
        ->andReturn($ticket);
    $repository->shouldReceive('createMessage')->never();
    $repository->shouldReceive('createPause')->never();
    $repository->shouldReceive('getSupportUsers')
        ->once()
        ->andReturn(collect());

    (new CreateTicketService($repository, helpDeskAuditLog()))->createByStaff([
        'title' => 'Impressora',
        'description' => null,
        'requester_id' => 10,
        'category_id' => 2,
        'sub_category_id' => 3,
    ], $staff);
});

it('removes uploaded files when ticket persistence fails', function () {
    Storage::fake('my_files');
    Event::fake();
    Notification::fake();

    $ticket = helpDeskTicket();
    $repository = Mockery::mock(TicketRepositoryInterface::class);
    $repository->shouldReceive('transaction')
        ->once()
        ->andReturnUsing(fn ($callback) => $callback());
    $repository->shouldReceive('createTicket')
        ->once()
        ->andReturn($ticket);
    $repository->shouldReceive('createFile')
        ->once()
        ->andThrow(new RuntimeException('Database failure'));

    $auditLog = Mockery::mock(AuditLogService::class);
    $auditLog->shouldReceive('recordCoreLog')
        ->once()
        ->withArgs(fn (...$arguments) => $arguments[1] === 'creation_failed'
            && $arguments[5]['exception_type'] === RuntimeException::class
            && $arguments[6] === 7);

    expect(fn () => (new CreateTicketService(
        $repository,
        $auditLog
    ))->createByStaff([
        'title' => 'Impressora',
        'description' => null,
        'requester_id' => 10,
        'category_id' => 2,
        'sub_category_id' => 3,
    ], helpDeskUser(7), [
        UploadedFile::fake()->create('manual.pdf', 10),
    ]))->toThrow(RuntimeException::class, 'Database failure');

    expect(Storage::disk('my_files')->allFiles())->toBe([]);
    Event::assertNotDispatched(TicketCreated::class);
    Notification::assertNothingSent();
});
