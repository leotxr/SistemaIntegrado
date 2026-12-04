<?php

namespace App\Services;

use App\Models\UserGroup;
use App\Repositories\Contracts\UserGroupRepositoryInterface;
use Illuminate\Support\Facades\DB;

class UserGroupService
{
    public function __construct(
        private UserGroupRepositoryInterface $groups,
        private AuditLogService $audit
    ) {
    }

    public function create(array $data): UserGroup
    {
        return DB::transaction(function () use ($data) {
            $group = $this->groups->create($data);
            $this->audit->recordCoreLog('user_groups', 'created', UserGroup::class, (string) $group->id,
                null, $group->only(['name', 'description']));

            return $group;
        });
    }
}
