<?php

namespace App\ValueObjects;

/**
 * A signed amount of US dollars in integer nanodollars, the result of subtracting one amount of
 * Money from another: a credit balance (negative when a user owes credits), a profit (negative
 * for a loss), or the gap between our records and Pixelforge's. Money itself is never negative.
 */
final readonly class SignedMoney
{
    private function __construct(public int $nanodollars) {}

    /**
     * The first amount minus the second. Prefer Money::minus().
     */
    public static function difference(Money $amount, Money $subtracted): self
    {
        return new self($amount->nanodollars - $subtracted->nanodollars);
    }

    public function isZero(): bool
    {
        return $this->nanodollars === 0;
    }

    public function isNegative(): bool
    {
        return $this->nanodollars < 0;
    }

    /**
     * Whether the amount is at least the given money, e.g. whether a balance can pay for it.
     */
    public function covers(Money $amount): bool
    {
        return $this->nanodollars >= $amount->nanodollars;
    }

    /**
     * How much more is needed to cover the amount; zero when it is already covered.
     */
    public function shortfallFor(Money $amount): Money
    {
        return Money::fromNanodollars(max(0, $amount->nanodollars - $this->nanodollars));
    }

    /**
     * The amount as a decimal dollar string with nine decimals and a leading minus when negative,
     * e.g. "12.500000000" or "-0.012000000".
     */
    public function toDecimal(): string
    {
        return ($this->isNegative() ? '-' : '').$this->absolute()->toDecimal();
    }

    /**
     * The amount for people to read, like Money::format() with a leading minus when negative, e.g. "-$0.07".
     */
    public function format(): string
    {
        return ($this->isNegative() ? '-' : '').$this->absolute()->format();
    }

    private function absolute(): Money
    {
        return Money::fromNanodollars(abs($this->nanodollars));
    }
}
