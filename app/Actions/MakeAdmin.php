<?php

namespace App\Actions;

use App\Models\User;
use App\Repositories\UserRepository;

final readonly class MakeAdmin
{
    public function __construct(private UserRepository $users) {}

    /**
     * Make the user with this email an operator, who can see the admin report.
     * Returns null when there is no such user.
     */
    public function handle(string $email): ?User
    {
        $user = $this->users->findByEmail($email);

        if ($user !== null) {
            $this->users->makeAdmin($user);
        }

        return $user;
    }
}
