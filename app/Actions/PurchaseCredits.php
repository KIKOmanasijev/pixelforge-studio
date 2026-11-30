<?php

namespace App\Actions;

use App\Enums\CreditPack;
use App\Models\CreditPurchase;
use App\Models\User;
use App\Repositories\CreditRepository;

final readonly class PurchaseCredits
{
    public function __construct(private CreditRepository $credits) {}

    /**
     * Add a credit pack to the user's balance. The purchase is fake: no payment is taken.
     */
    public function handle(User $user, CreditPack $pack): CreditPurchase
    {
        return $this->credits->recordPurchase($user, $pack->amount());
    }
}
