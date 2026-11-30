<?php

namespace App\Data;

/**
 * What Pixelforge billed us for each UTC day of a date range, and in total, from GET /v1/usage.
 * It is the source of truth for our provider costs.
 */
final readonly class PixelforgeUsageData
{
    /**
     * @param  array<string, PixelforgeDailyUsageData>  $days  Keyed by date (Y-m-d). Days without usage are included, with zeros.
     */
    public function __construct(
        public array $days,
        public PixelforgeDailyUsageData $total,
    ) {}

    /**
     * @param  array{data: list<array{date: string, generations: int, input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int, cost_usd: string}>, total: array{generations: int, input_text_tokens: int, input_image_tokens: int, output_tokens: int, reasoning_tokens: int, cost_usd: string}}  $usage
     */
    public static function fromArray(array $usage): self
    {
        $days = [];

        foreach ($usage['data'] as $day) {
            $days[$day['date']] = PixelforgeDailyUsageData::fromArray($day);
        }

        return new self(
            days: $days,
            total: PixelforgeDailyUsageData::fromArray($usage['total']),
        );
    }

    public function forDay(string $date): ?PixelforgeDailyUsageData
    {
        return $this->days[$date] ?? null;
    }
}
