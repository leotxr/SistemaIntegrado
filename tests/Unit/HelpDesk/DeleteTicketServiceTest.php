<?php

namespace Tests\Unit\HelpDesk;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Modules\HelpDesk\Entities\Ticket;
use Modules\HelpDesk\Entities\TicketFile;
use Modules\HelpDesk\Services\DeleteTicketService;
use Tests\TestCase;

class DeleteTicketServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('requester_id')->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->timestamps();
        });
        Schema::create('ticket_files', function (Blueprint $table) {
            $table->id();
            $table->string('url');
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();
            $table->foreign('ticket_id')
                ->references('id')
                ->on('tickets');
        });
        (require database_path(
            'migrations/2026_12_03_000000_create_audit_logs_table.php'
        ))->up();
    }

    public function test_delete_removes_ticket_files_and_stored_attachments(): void
    {
        Storage::fake('my_files');
        Storage::disk('my_files')->put('storage/helpdesk/1/document.pdf', 'pdf');

        $ticket = Ticket::create([
            'title' => 'Chamado com anexo',
            'requester_id' => 10,
            'status_id' => 1,
        ]);
        TicketFile::create([
            'url' => 'storage/helpdesk/1/document.pdf',
            'ticket_id' => $ticket->id,
            'user_id' => 10,
        ]);
        $actor = new User();
        $actor->id = 10;

        $this->app->make(DeleteTicketService::class)->delete($ticket, $actor);

        $this->assertDatabaseMissing('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseMissing('ticket_files', ['ticket_id' => $ticket->id]);
        $this->assertFalse(Storage::disk('my_files')->exists(
            'storage/helpdesk/1/document.pdf'
        ));
        $this->assertDatabaseHas('core_audit_logs', [
            'category' => 'helpdesk_tickets',
            'action' => 'deleted',
            'subject_id' => (string) $ticket->id,
            'actor_id' => 10,
        ]);
    }
}
