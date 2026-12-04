<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface UserRepositoryInterface
{
    public function paginate(string $search, int $perPage = 10): LengthAwarePaginator;

    public function findOrFail(int $id): User;

    public function create(array $data): User;

    public function update(User $user, array $data): User;

    public function delete(User $user): void;

    public function assignRole(User $user, string $role): ?array;

    public function removeRole(User $user, string $role): ?array;

    public function assignPermission(User $user, string $permission): ?array;

    public function revokePermission(User $user, string $permission): ?array;
}
