<?php

namespace App\Actions;

use App\Data\CreditBalanceData;
use App\Models\User;
use App\Repositories\CreditRepository;

final readonly class GetCreditBalance
{
    public function __construct(private CreditRepository $credits) {}

    /**
     * The user's available credits (what they bought minus what their generations cost or hold),
     * and how much unfinished generations hold.
     */
    public function handle(User $user): CreditBalanceData
    {
        return new CreditBalanceData(
            available: $this->credits->balanceFor($user),
            held: $this->credits->heldFor($user),
        );
    }
}
