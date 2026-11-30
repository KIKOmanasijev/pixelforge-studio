<?php

namespace App\Data;

use App\ValueObjects\MoneyDifference;

/**
 * How our records compare with what Pixelforge billed: our provider cost against its cost_usd,
 * and our succeeded generations against its billed generations (failed ones are never billed).
 * Each difference is ours minus Pixelforge's, so a positive one means we recorded more.
 */
final readonly class ReconciliationData
{
    public function __construct(
        public MoneyDifference $costDifference,
        public int $generationsDifference,
    ) {}

    public static function compare(GenerationTotalsData $ours, PixelforgeDailyUsageData $pixelforge): self
    {
        return new self(
            costDifference: MoneyDifference::between($ours->providerCost, $pixelforge->cost),
            generationsDifference: $ours->succeeded - $pixelforge->generations,
        );
    }

    public function matches(): bool
    {
        return $this->costDifference->isZero() && $this->generationsDifference === 0;
    }

    /**
     * @return array{matches: bool, cost_difference: string, generations_difference: int}
     */
    public function toArray(): array
    {
        return [
            'matches' => $this->matches(),
            'cost_difference' => $this->costDifference->toDecimal(),
            'generations_difference' => $this->generationsDifference,
        ];
    }
}
