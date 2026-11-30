<?php

namespace App\Console\Commands;

use App\Actions\MakeAdmin as MakeAdminAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:make-admin {email : The email address of an existing user}')]
#[Description('Make a user an operator, who can see the admin report')]
class MakeAdmin extends Command
{
    public function handle(MakeAdminAction $makeAdmin): int
    {
        $email = (string) $this->argument('email');

        if ($makeAdmin->handle($email) === null) {
            $this->error("There is no user with the email {$email}.");

            return self::FAILURE;
        }

        $this->info("{$email} is now an admin.");

        return self::SUCCESS;
    }
}
