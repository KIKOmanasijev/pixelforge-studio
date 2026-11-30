<?php

namespace App\Data;

use App\ValueObjects\Money;
use App\ValueObjects\TokenUsage;

/**
 * What Pixelforge billed us on one UTC day (or over a whole range, for the total),
 * as GET /v1/usage reports it. A generation is billed on the day it completed.
 */
final readonly class PixelforgeDailyUsageData
{
    public function __construct(
        public ?string $date,
        public int $generations,
        public TokenUsage $tokens,
        public Money $cost,
    ) {}

    /**
     * @param  array{date?: string, generations: int, input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int, cost_usd: string}  $usage
     */
    public static function fromArray(array $usage): self
    {
        return new self(
            date: $usage['date'] ?? null,
            generations: $usage['generations'],
            tokens: TokenUsage::fromArray($usage),
            cost: Money::fromDecimal($usage['cost_usd']),
        );
    }

    /**
     * @return array{generations: int, total_tokens: int, cost: string}
     */
    public function toArray(): array
    {
        return [
            'generations' => $this->generations,
            'total_tokens' => $this->tokens->total(),
            'cost' => $this->cost->toDecimal(),
        ];
    }
}
