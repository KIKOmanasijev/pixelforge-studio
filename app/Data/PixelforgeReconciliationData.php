<?php

namespace App\Data;

/**
 * The admin report's comparison with Pixelforge's usage, for each day and the whole range,
 * or why Pixelforge's usage could not be loaded.
 */
final readonly class PixelforgeReconciliationData
{
    /**
     * @param  'invalid_api_key'|'rate_limited'|'invalid_response'|'unavailable'|'rejected'|null  $failure
     * @param  array<string, ReconciliationData>  $days  Keyed by date (Y-m-d).
     */
    private function __construct(
        public ?string $failure,
        public ?ReconciliationData $total,
        public array $days,
    ) {}

    /**
     * @param  array<string, ReconciliationData>  $days
     */
    public static function loaded(ReconciliationData $total, array $days): self
    {
        return new self(null, $total, $days);
    }

    /**
     * @param  'invalid_api_key'|'rate_limited'|'invalid_response'|'unavailable'|'rejected'  $reason
     */
    public static function failed(string $reason): self
    {
        return new self($reason, null, []);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'failure' => $this->failure,
            'total' => $this->total?->toArray(),
            'days' => array_map(fn (ReconciliationData $day): array => $day->toArray(), $this->days),
        ];
    }
}
