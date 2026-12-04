<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Models\UserGroup;
use App\Repositories\AuditLogRepository;
use App\Services\AccessControlService;
use App\Services\UserGroupService;
use App\Services\UserService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Mockery;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CoreManagementServiceTest extends TestCase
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
            $table->string('password');
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('user_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_03_000000_create_audit_logs_table.php'))->up();
        require_once database_path('migrations/2023_01_19_110817_create_permission_tables.php');
        (new \CreatePermissionTables())->up();

        $this->actingAs(User::create([
            'name' => 'Admin',
            'lastname' => 'Test',
            'username' => 'admin',
            'password' => Hash::make('secret'),
        ]));
    }

    public function test_role_permission_and_group_creation_are_audited(): void
    {
        $access = $this->app->make(AccessControlService::class);
        $role = $access->createRole('financeiro');
        $permission = $access->createPermission('view-reports');
        $group = $this->app->make(UserGroupService::class)->create([
            'name' => 'Financeiro',
            'description' => 'Setor financeiro',
        ]);

        foreach ([
            ['roles', Role::class, $role->id],
            ['permissions', Permission::class, $permission->id],
            ['user_groups', UserGroup::class, $group->id],
        ] as [$category, $type, $id]) {
            $log = DB::table('core_audit_logs')->where('category', $category)->first();
            $this->assertSame('created', $log->action);
            $this->assertSame($type, $log->subject_type);
            $this->assertSame((string) $id, $log->subject_id);
            $this->assertEquals(auth()->id(), $log->actor_id);
            $this->assertNull($log->old_values);
            $this->assertNotEmpty(json_decode($log->new_values, true)['name']);
        }
    }

    public function test_role_permission_changes_are_audited_only_when_they_change(): void
    {
        $role = Role::create(['name' => 'financeiro']);
        $permission = Permission::create(['name' => 'view-reports']);
        $service = $this->app->make(AccessControlService::class);

        $service->assignPermission($role->id, $permission->id);
        $service->assignPermission($role->id, $permission->id);
        $service->revokePermission($role->id, $permission->id);
        $service->revokePermission($role->id, $permission->id);

        $logs = DB::table('core_audit_logs')->where('category', 'role_permissions')->orderBy('id')->get();
        $this->assertCount(2, $logs);
        $this->assertSame('assigned', $logs[0]->action);
        $this->assertSame('revoked', $logs[1]->action);
        $this->assertNull($logs[0]->old_values);
        $this->assertNull($logs[1]->new_values);
        $this->assertSame('view-reports', json_decode($logs[0]->new_values, true)['permission']['name']);
        $this->assertSame('view-reports', json_decode($logs[1]->old_values, true)['permission']['name']);
        $this->assertFalse($role->permissions()->whereKey($permission->id)->exists());
    }

    public function test_user_role_and_direct_permission_changes_are_audited(): void
    {
        $role = Role::create(['name' => 'financeiro']);
        $permission = Permission::create(['name' => 'view-reports']);
        $role->givePermissionTo($permission);
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => Hash::make('secret'),
        ]);
        $service = $this->app->make(UserService::class);

        $service->assignRole($user, 'financeiro');
        $service->assignRole($user, 'financeiro');
        $service->assignPermission($user, 'view-reports');
        $service->assignPermission($user, 'view-reports');
        $service->revokePermission($user, 'view-reports');
        $service->revokePermission($user, 'view-reports');
        $service->removeRole($user, 'financeiro');
        $service->removeRole($user, 'financeiro');

        foreach (['user_roles' => 'role', 'user_permissions' => 'permission'] as $category => $key) {
            $logs = DB::table('core_audit_logs')->where('category', $category)->orderBy('id')->get();
            $this->assertCount(2, $logs);
            $this->assertSame('assigned', $logs[0]->action);
            $this->assertSame('revoked', $logs[1]->action);
            $this->assertSame(json_decode($logs[0]->new_values, true)[$key], json_decode($logs[1]->old_values, true)[$key]);
            $this->assertEquals($user->id, $logs[0]->subject_id);
        }
        $this->assertFalse($user->roles()->exists());
        $this->assertFalse($user->permissions()->exists());
    }

    public function test_audit_failure_rolls_back_role_permission_assignment(): void
    {
        $role = Role::create(['name' => 'financeiro']);
        $permission = Permission::create(['name' => 'view-reports']);
        $logs = Mockery::mock(AuditLogRepository::class);
        $logs->shouldReceive('insertCoreAuditLog')->once()->andThrow(new RuntimeException('Audit unavailable'));
        $this->app->instance(AuditLogRepository::class, $logs);

        try {
            $this->app->make(AccessControlService::class)->assignPermission($role->id, $permission->id);
            $this->fail('Audit failure should abort the assignment.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Audit unavailable', $exception->getMessage());
        }

        $this->assertFalse($role->permissions()->whereKey($permission->id)->exists());
    }

    public function test_initial_role_and_registration_permission_are_audited(): void
    {
        Role::create(['name' => 'financeiro']);
        Permission::create(['name' => 'user']);
        $service = $this->app->make(UserService::class);
        $user = $service->create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => 'secret', 'role' => 'financeiro',
        ]);
        $registered = $service->register([
            'name' => 'Maria', 'lastname' => 'Silva', 'username' => 'maria',
            'password' => 'secret',
        ]);

        $this->assertDatabaseHas('core_audit_logs', [
            'category' => 'user_roles', 'action' => 'assigned', 'subject_id' => (string) $user->id,
        ]);
        $this->assertDatabaseHas('core_audit_logs', [
            'category' => 'user_permissions', 'action' => 'assigned', 'subject_id' => (string) $registered->id,
        ]);
    }

    public function test_audit_failure_rolls_back_user_permission_and_group_creation(): void
    {
        Permission::create(['name' => 'view-reports']);
        $user = User::create([
            'name' => 'Ana', 'lastname' => 'Silva', 'username' => 'ana',
            'password' => Hash::make('secret'),
        ]);
        $logs = Mockery::mock(AuditLogRepository::class);
        $logs->shouldReceive('insertCoreAuditLog')->twice()->andThrow(new RuntimeException('Audit unavailable'));
        $this->app->instance(AuditLogRepository::class, $logs);

        foreach ([
            fn () => $this->app->make(UserService::class)->assignPermission($user, 'view-reports'),
            fn () => $this->app->make(UserGroupService::class)->create(['name' => 'Financeiro']),
        ] as $operation) {
            try {
                $operation();
                $this->fail('Audit failure should abort the operation.');
            } catch (RuntimeException $exception) {
                $this->assertSame('Audit unavailable', $exception->getMessage());
            }
        }

        $this->assertFalse($user->permissions()->exists());
        $this->assertDatabaseMissing('user_groups', ['name' => 'Financeiro']);
    }
}
