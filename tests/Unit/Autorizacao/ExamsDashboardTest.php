<?php

namespace Tests\Unit\Autorizacao;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Autorizacao\Http\Livewire\Dashboard\ExamsDashboard;
use Tests\TestCase;

class ExamsDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('lastname')->nullable();
            $table->softDeletes();
        });
        Schema::create('exam_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('order_to_show');
        });
        Schema::create('protocols', function (Blueprint $table) {
            $table->id();
            $table->string('paciente_name');
            $table->unsignedBigInteger('user_id');
            $table->boolean('recebido')->nullable();
            $table->softDeletes();
        });
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('protocol_id');
            $table->unsignedBigInteger('exam_status_id');
            $table->string('name');
            $table->string('convenio');
            $table->date('exam_date')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * @dataProvider statusProvider
     */
    public function test_status_list_displays_requesters_even_when_missing_or_deleted(int $statusId): void
    {
        DB::table('exam_statuses')->insert([
            'id' => $statusId,
            'name' => 'Pendente',
            'order_to_show' => 1,
        ]);
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Ativo', 'lastname' => null, 'deleted_at' => null],
            ['id' => 2, 'name' => 'Excluido', 'lastname' => 'Sobrenome', 'deleted_at' => now()],
        ]);
        DB::table('protocols')->insert([
            ['id' => 20, 'paciente_name' => 'Paciente Um', 'user_id' => 1],
            ['id' => 21, 'paciente_name' => 'Paciente Dois', 'user_id' => 2],
            ['id' => 22, 'paciente_name' => 'Paciente Tres', 'user_id' => 999],
        ]);
        foreach ([20, 21, 22] as $protocolId) {
            DB::table('exams')->insert([
                'protocol_id' => $protocolId,
                'exam_status_id' => $statusId,
                'name' => 'Exame',
                'convenio' => 'Convenio',
                'updated_at' => now(),
            ]);
        }

        Livewire::test(ExamsDashboard::class)
            ->call('selectStatus', $statusId)
            ->assertSee('Paciente Um')
            ->assertSee('Paciente Dois')
            ->assertSee('Paciente Tres')
            ->assertSee('Ativo')
            ->assertSee('Excluido Sobrenome')
            ->assertSeeHtml('<td class="px-6 py-2">? </td>')
            ->assertSee('Pendente');
    }

    public function statusProvider(): array
    {
        return [[1], [6]];
    }
}
