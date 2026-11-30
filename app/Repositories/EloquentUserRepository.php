<?php

namespace App\Repositories;

use App\Models\User;

final class EloquentUserRepository implements UserRepository
{
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function makeAdmin(User $user): void
    {
        $user->forceFill(['is_admin' => true])->save();
    }
}
