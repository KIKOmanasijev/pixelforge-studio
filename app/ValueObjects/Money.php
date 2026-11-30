<?php

namespace App\ValueObjects;

use InvalidArgumentException;

/**
 * An amount of US dollars, held as integer nanodollars (1 USD = 1,000,000,000)
 * so Pixelforge's fractions of a cent are kept exactly, without floats.
 */
final readonly class Money
{
    private const int NANODOLLARS_PER_DOLLAR = 1_000_000_000;

    private function __construct(public int $nanodollars)
    {
        if ($nanodollars < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }
    }

    public static function fromNanodollars(int $nanodollars): self
    {
        return new self($nanodollars);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * Create money from a decimal dollar string such as "12.50" or "0.046125000".
     */
    public static function fromDecimal(string $dollars): self
    {
        [$whole, $fraction] = array_pad(explode('.', trim($dollars), 2), 2, '');

        return new self((int) $whole * self::NANODOLLARS_PER_DOLLAR + (int) str_pad(substr($fraction, 0, 9), 9, '0'));
    }

    /**
     * The amount as a decimal dollar string with nine decimals, e.g. "0.046125000".
     */
    public function toDecimal(): string
    {
        return intdiv($this->nanodollars, self::NANODOLLARS_PER_DOLLAR)
            .'.'.str_pad((string) ($this->nanodollars % self::NANODOLLARS_PER_DOLLAR), 9, '0', STR_PAD_LEFT);
    }

    public function plus(self $other): self
    {
        return new self($this->nanodollars + $other->nanodollars);
    }

    /**
     * The amount with a percentage added, rounded half up to the nearest nanodollar.
     */
    public function withMarkup(int $percent): self
    {
        return new self(intdiv($this->nanodollars * (100 + $percent) + 50, 100));
    }

    public function equals(self $other): bool
    {
        return $this->nanodollars === $other->nanodollars;
    }
}
