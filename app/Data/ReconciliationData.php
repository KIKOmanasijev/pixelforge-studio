<?php

namespace App\Data;

use App\ValueObjects\SignedMoney;

/**
 * Our totals for a day (or the whole range) next to what Pixelforge billed for it.
 *
 * Cost is the hard check: our provider cost must equal Pixelforge's cost_usd exactly. The
 * generation counts are only a hint, because the docs don't say whether Pixelforge's count
 * includes failed generations (which are never billed). Differences are Pixelforge's figure
 * minus ours, so a positive one means Pixelforge billed more than we recorded.
 */
final readonly class ReconciliationData
{
    public function __construct(
        public GenerationTotalsData $ours,
        public PixelforgeBilledData $billed,
    ) {}

    public function costDifference(): SignedMoney
    {
        return $this->billed->cost->minus($this->ours->providerCost);
    }

    public function generationsDifference(): int
    {
        return $this->billed->generations - $this->ours->succeeded;
    }

    public function matches(): bool
    {
        return $this->costDifference()->isZero();
    }

    /**
     * Credit spend minus what Pixelforge billed, which is the real profit when our records are off.
     */
    public function profit(): SignedMoney
    {
        return $this->ours->creditSpend->minus($this->billed->cost);
    }

    /**
     * @return array{billed: array{generations: int, cost: string}, matches: bool, cost_difference: string, generations_difference: int, profit: string}
     */
    public function toArray(): array
    {
        return [
            'billed' => $this->billed->toArray(),
            'matches' => $this->matches(),
            'cost_difference' => $this->costDifference()->toDecimal(),
            'generations_difference' => $this->generationsDifference(),
            'profit' => $this->profit()->toDecimal(),
        ];
    }
}
