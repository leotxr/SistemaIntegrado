<?php

namespace App\Repositories;

use App\Models\UserGroup;
use App\Repositories\Contracts\UserGroupRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

class UserGroupRepository implements UserGroupRepositoryInterface
{
    public function allForSelection(): Collection
    {
        return UserGroup::query()
            ->select(['id', 'name'])
            ->orderBy('name')
            ->get();
    }

    public function allWithUserCount(): Collection
    {
        return UserGroup::query()
            ->select(['id', 'name'])
            ->withCount('users')
            ->orderBy('name')
            ->get();
    }

    public function create(array $data): UserGroup
    {
        return UserGroup::create($data);
    }
}
