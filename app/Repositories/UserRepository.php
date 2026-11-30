<?php

namespace App\Repositories;

use App\Models\User;

interface UserRepository
{
    public function findByEmail(string $email): ?User;

    /**
     * Let the user see the admin report.
     */
    public function makeAdmin(User $user): void;
}
