<?php

namespace App\Data;

use App\ValueObjects\Money;

/**
 * What Pixelforge billed us on one UTC day, or over a whole date range, as GET /v1/usage reports it.
 */
final readonly class PixelforgeBilledData
{
    public function __construct(
        public int $generations,
        public Money $cost,
    ) {}

    public static function zero(): self
    {
        return new self(0, Money::zero());
    }

    /**
     * @param  array{generations: int, cost_usd: string}  $usage
     */
    public static function fromArray(array $usage): self
    {
        return new self($usage['generations'], Money::fromDecimal($usage['cost_usd']));
    }

    /**
     * @return array{generations: int, cost: string}
     */
    public function toArray(): array
    {
        return [
            'generations' => $this->generations,
            'cost' => $this->cost->toDecimal(),
        ];
    }
}
