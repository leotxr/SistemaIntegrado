<?php

namespace App\Services;

use App\Models\UserGroup;
use App\Repositories\Contracts\UserGroupRepositoryInterface;

class UserGroupService
{
    public function __construct(
        private UserGroupRepositoryInterface $groups
    ) {
    }

    public function create(array $data): UserGroup
    {
        return $this->groups->create($data);
    }
}
