<?php

declare(strict_types=1);

namespace App\Modules\Users\Repositories;

use App\Modules\Users\Enums\Role;
use App\Modules\Users\Models\User;

final class EloquentUserRepository implements UserRepositoryInterface
{
    public function findById(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findByPhone(string $phone): ?User
    {
        return User::query()->where('phone', $phone)->first();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function existsByPhone(string $phone): bool
    {
        return User::query()->where('phone', $phone)->exists();
    }
}
