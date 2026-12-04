<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Repositories\AuditLogRepository;
use App\Services\UserService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class UserAuditTest extends TestCase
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
            $table->string('lastname');
            $table->string('username');
            $table->string('email')->nullable();
            $table->unsignedBigInteger('user_group_id')->nullable();
            $table->string('password');
            $table->string('profile_img')->nullable();
            $table->string('signature')->nullable();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_03_000000_create_audit_logs_table.php'))->up();

        $actor = User::create([
            'name' => 'Admin',
            'lastname' => 'Test',
            'username' => 'admin',
            'password' => Hash::make('admin-secret'),
        ]);
        $this->actingAs($actor);
    }

    public function test_user_crud_records_only_safe_values_and_changes(): void
    {
        $service = $this->app->make(UserService::class);
        $user = $service->create([
            'name' => 'Ana',
            'lastname' => 'Silva',
            'username' => 'ana',
            'email' => 'ana@example.test',
            'user_group_id' => 1,
            'password' => 'secret-password',
        ]);

        $created = DB::table('core_audit_logs')->where('action', 'created')->first();
        $this->assertSame('users', $created->category);
        $this->assertSame(User::class, $created->subject_type);
        $this->assertSame((string) $user->id, $created->subject_id);
        $this->assertEquals(auth()->id(), $created->actor_id);
        $this->assertNull($created->old_values);
        $this->assertSame('Ana', json_decode($created->new_values, true)['name']);
        $this->assertStringNotContainsString('password', $created->new_values);
        $this->assertStringNotContainsString('secret-password', $created->new_values);
        $this->assertEqualsWithDelta(now('UTC')->timestamp, strtotime($created->occurred_at.' UTC'), 5);

        $service->update($user, ['name' => 'Maria', 'email' => null]);
        $updated = DB::table('core_audit_logs')->where('action', 'updated')->first();
        $this->assertSame(['name' => 'Ana', 'email' => 'ana@example.test'], json_decode($updated->old_values, true));
        $this->assertSame(['name' => 'Maria', 'email' => null], json_decode($updated->new_values, true));

        $service->update($user, ['name' => 'Maria']);
        $this->assertSame(1, DB::table('core_audit_logs')->where('action', 'updated')->count());

        $service->delete($user);
        $deleted = DB::table('core_audit_logs')->where('action', 'deleted')->first();
        $this->assertSame('Maria', json_decode($deleted->old_values, true)['name']);
        $this->assertNull($deleted->new_values);
        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    public function test_group_and_password_updates_are_audited_without_passwords(): void
    {
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'user_group_id' => 1, 'password' => Hash::make('old-secret'),
        ]);
        $service = $this->app->make(UserService::class);
        $service->updateGroup($user, 2);
        $service->updateGroup($user, 2);
        $service->updatePassword($user, 'new-secret');

        $group = DB::table('core_audit_logs')->where('action', 'updated')->first();
        $this->assertEquals(['user_group_id' => 1], json_decode($group->old_values, true));
        $this->assertEquals(['user_group_id' => 2], json_decode($group->new_values, true));
        $this->assertSame(1, DB::table('core_audit_logs')->where('action', 'updated')->count());
        $password = DB::table('core_audit_logs')->where('action', 'password_updated')->first();
        $this->assertNull($password->old_values);
        $this->assertNull($password->new_values);
        $this->assertTrue(Hash::check('new-secret', $user->refresh()->password));
    }

    public function test_audit_failure_rolls_back_the_user_change(): void
    {
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => Hash::make('secret'),
        ]);
        $logs = Mockery::mock(AuditLogRepository::class);
        $logs->shouldReceive('insertCoreAuditLog')->once()->andThrow(new RuntimeException('Audit unavailable'));
        $this->app->instance(AuditLogRepository::class, $logs);

        try {
            $this->app->make(UserService::class)->update($user, ['name' => 'Maria']);
            $this->fail('Audit failure should abort the update.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }

        $this->assertSame('Ana', $user->fresh()->name);
    }

    public function test_audit_failure_removes_new_files_and_restores_the_user(): void
    {
        Storage::fake('my_files');
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => Hash::make('secret'), 'profile_img' => 'previous-photo',
        ]);
        Storage::disk('my_files')->put('previous-photo', 'previous');
        $logs = Mockery::mock(AuditLogRepository::class);
        $logs->shouldReceive('insertCoreAuditLog')->once()->andThrow(new RuntimeException('Audit unavailable'));
        $this->app->instance(AuditLogRepository::class, $logs);

        try {
            $this->app->make(UserService::class)->update(
                $user,
                ['name' => 'Maria'],
                UploadedFile::fake()->create('photo.jpg'),
                UploadedFile::fake()->create('signature.pdf')
            );
            $this->fail('Audit failure should abort the update.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }

        $this->assertSame('Ana', $user->fresh()->name);
        $this->assertSame('previous-photo', $user->fresh()->profile_img);
        $this->assertSame(['previous-photo'], Storage::disk('my_files')->allFiles());
    }

    public function test_failed_file_storage_aborts_the_user_update(): void
    {
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => Hash::make('secret'),
        ]);
        $photo = Mockery::mock(UploadedFile::class);
        $photo->shouldReceive('store')->once()->andReturn(false);

        try {
            $this->app->make(UserService::class)->update($user, ['name' => 'Maria'], $photo);
            $this->fail('Storage failure should abort the update.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Falha ao armazenar arquivo do usuário.', $exception->getMessage());
        }

        $this->assertSame('Ana', $user->fresh()->name);
        $this->assertSame(0, DB::table('core_audit_logs')->count());
    }

}
