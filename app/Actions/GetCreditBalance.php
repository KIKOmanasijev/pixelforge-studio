<?php

namespace App\Actions;

use App\Models\User;
use App\Repositories\CreditRepository;
use App\ValueObjects\Balance;

final readonly class GetCreditBalance
{
    public function __construct(private CreditRepository $credits) {}

    /**
     * The user's credits: what they bought minus what their generations cost or hold.
     */
    public function handle(User $user): Balance
    {
        return $this->credits->balanceFor($user);
    }
}
