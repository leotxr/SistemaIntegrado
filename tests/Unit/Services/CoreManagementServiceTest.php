<?php

namespace Tests\Unit\Services;

use App\Models\User;
use App\Models\UserGroup;
use App\Repositories\Contracts\AccessControlRepositoryInterface;
use App\Repositories\Contracts\UserGroupRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\AccessControlService;
use App\Services\UserGroupService;
use App\Services\UserService;
use Mockery;
use PHPUnit\Framework\TestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CoreManagementServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_user_group_is_updated_through_repository(): void
    {
        $repository = Mockery::mock(UserRepositoryInterface::class);
        $user = Mockery::mock(User::class);

        $repository->shouldReceive('update')
            ->once()
            ->with($user, ['user_group_id' => 7])
            ->andReturn($user);

        (new UserService($repository))->updateGroup($user, 7);
    }

    public function test_user_group_creation_is_delegated_to_repository(): void
    {
        $repository = Mockery::mock(UserGroupRepositoryInterface::class);
        $group = new UserGroup(['name' => 'Financeiro', 'description' => '']);
        $data = ['name' => 'Financeiro', 'description' => ''];

        $repository->shouldReceive('create')
            ->once()
            ->with($data)
            ->andReturn($group);

        $this->assertSame($group, (new UserGroupService($repository))->create($data));
    }

    public function test_permission_assignment_is_coordinated_by_service(): void
    {
        $repository = Mockery::mock(AccessControlRepositoryInterface::class);
        $role = Mockery::mock(Role::class);
        $permission = Mockery::mock(Permission::class);

        $repository->shouldReceive('findRoleOrFail')->once()->with(3)->andReturn($role);
        $repository->shouldReceive('findPermissionOrFail')->once()->with(11)->andReturn($permission);
        $repository->shouldReceive('assignPermission')
            ->once()
            ->with($role, $permission);

        (new AccessControlService($repository))->assignPermission(3, 11);
    }
}
