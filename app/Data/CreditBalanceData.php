<?php

namespace App\Data;

use App\ValueObjects\Money;
use App\ValueObjects\SignedMoney;

/**
 * A user's credits: what they have available to spend, and how much of what they bought is
 * held by unfinished generations (their worst-case estimate) until they finish.
 */
final readonly class CreditBalanceData
{
    public function __construct(
        public SignedMoney $available,
        public Money $held,
    ) {}
}
