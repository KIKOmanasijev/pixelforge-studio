<?php

namespace App\Data;

use App\ValueObjects\Balance;
use App\ValueObjects\Money;

/**
 * A user's credits: what they have available to spend, and how much of what they bought is
 * held by unfinished generations (their worst-case estimate) until they finish.
 */
final readonly class CreditBalanceData
{
    public function __construct(
        public Balance $available,
        public Money $held,
    ) {}
}
