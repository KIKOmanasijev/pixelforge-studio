<?php

namespace App\Data;

use App\ValueObjects\Money;
use App\ValueObjects\SignedMoney;

/**
 * Totals over a set of finished generations: how many succeeded and failed, what users were
 * charged (credit spend) and what Pixelforge charged us (provider cost).
 */
final readonly class GenerationTotalsData
{
    public function __construct(
        public int $succeeded,
        public int $failed,
        public Money $creditSpend,
        public Money $providerCost,
    ) {}

    public static function zero(): self
    {
        return new self(0, 0, Money::zero(), Money::zero());
    }

    public function plus(self $other): self
    {
        return new self(
            succeeded: $this->succeeded + $other->succeeded,
            failed: $this->failed + $other->failed,
            creditSpend: $this->creditSpend->plus($other->creditSpend),
            providerCost: $this->providerCost->plus($other->providerCost),
        );
    }

    /**
     * Credit spend minus provider cost, as we recorded it.
     */
    public function profit(): SignedMoney
    {
        return $this->creditSpend->minus($this->providerCost);
    }

    /**
     * Profit as a percentage of credit spend with one decimal, e.g. "20.0", or null without spend.
     * It is only for display, so a float is precise enough; money itself never goes through floats.
     */
    public function marginPercent(): ?string
    {
        if ($this->creditSpend->nanodollars === 0) {
            return null;
        }

        return number_format($this->profit()->nanodollars / $this->creditSpend->nanodollars * 100, 1, '.', '');
    }

    /**
     * @return array{succeeded: int, failed: int, credit_spend: string, provider_cost: string, profit: string, margin_percent: string|null}
     */
    public function toArray(): array
    {
        return [
            'succeeded' => $this->succeeded,
            'failed' => $this->failed,
            'credit_spend' => $this->creditSpend->toDecimal(),
            'provider_cost' => $this->providerCost->toDecimal(),
            'profit' => $this->profit()->toDecimal(),
            'margin_percent' => $this->marginPercent(),
        ];
    }
}
