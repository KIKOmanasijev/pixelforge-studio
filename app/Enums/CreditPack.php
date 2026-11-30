<?php

namespace App\Enums;

use App\ValueObjects\Money;

/**
 * The credit packs a user can buy, in whole US dollars.
 */
enum CreditPack: int
{
    case Five = 5;
    case Ten = 10;
    case TwentyFive = 25;

    public function amount(): Money
    {
        return Money::fromDecimal((string) $this->value);
    }
}
