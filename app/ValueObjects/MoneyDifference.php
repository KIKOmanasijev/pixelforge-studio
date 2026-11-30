<?php

namespace App\ValueObjects;

/**
 * A signed amount of US dollars in integer nanodollars, such as a profit (which can be a loss)
 * or the gap between our records and Pixelforge's. Money itself is never negative.
 */
final readonly class MoneyDifference
{
    private function __construct(public int $nanodollars) {}

    /**
     * The first amount minus the second.
     */
    public static function between(Money $amount, Money $subtracted): self
    {
        return new self($amount->nanodollars - $subtracted->nanodollars);
    }

    public function isZero(): bool
    {
        return $this->nanodollars === 0;
    }

    /**
     * The amount as a decimal dollar string with nine decimals and a leading minus when negative,
     * e.g. "-0.046125000".
     */
    public function toDecimal(): string
    {
        $absolute = Money::fromNanodollars(abs($this->nanodollars))->toDecimal();

        return $this->nanodollars < 0 ? "-{$absolute}" : $absolute;
    }
}
