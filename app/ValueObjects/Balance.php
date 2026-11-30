<?php

namespace App\ValueObjects;

/**
 * A user's credit balance, in integer nanodollars like Money.
 *
 * Unlike Money it can be negative. A generation is only created when the balance covers its
 * worst-case estimate, but the final charge can still end up higher: when Pixelforge raises its
 * rates between the estimate and the submission, or when a generation we gave up submitting
 * turns out to have succeeded after all. Showing that debt is more honest than hiding it, and
 * the user simply cannot generate again until a purchase covers it.
 */
final readonly class Balance
{
    public function __construct(public int $nanodollars) {}

    public static function of(Money $purchased, Money $spent): self
    {
        return new self($purchased->nanodollars - $spent->nanodollars);
    }

    public function covers(Money $amount): bool
    {
        return $this->nanodollars >= $amount->nanodollars;
    }

    /**
     * How much more the user needs to cover the amount; zero when the balance already covers it.
     */
    public function shortfallFor(Money $amount): Money
    {
        return Money::fromNanodollars(max(0, $amount->nanodollars - $this->nanodollars));
    }

    /**
     * The balance as a decimal dollar string with nine decimals, e.g. "12.500000000" or "-0.012000000".
     */
    public function toDecimal(): string
    {
        $decimal = Money::fromNanodollars(abs($this->nanodollars))->toDecimal();

        return $this->nanodollars < 0 ? '-'.$decimal : $decimal;
    }
}
