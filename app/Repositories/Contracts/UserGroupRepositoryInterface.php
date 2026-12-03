<?php

namespace App\Repositories\Contracts;

use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Collection;

interface UserGroupRepositoryInterface
{
    public function allForSelection(): Collection;

    public function allWithUserCount(): Collection;

    public function create(array $data): UserGroup;
}
