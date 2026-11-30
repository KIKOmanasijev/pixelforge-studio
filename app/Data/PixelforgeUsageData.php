<?php

namespace App\Data;

use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * What Pixelforge billed us for each UTC day of a date range, and in total, from GET /v1/usage.
 * It is the source of truth for our provider costs. A generation is billed on the day it completed.
 */
final readonly class PixelforgeUsageData
{
    /**
     * @param  array<string, PixelforgeBilledData>  $days  Keyed by date (Y-m-d).
     */
    public function __construct(
        public array $days,
        public PixelforgeBilledData $total,
    ) {}

    /**
     * @param  array<mixed>  $usage
     *
     * @throws InvalidArgumentException when the usage does not have the documented shape.
     */
    public static function fromArray(array $usage): self
    {
        $validator = Validator::make($usage, [
            'data' => ['present', 'array', 'list'],
            'data.*.date' => ['required', 'date_format:Y-m-d'],
            'data.*.generations' => ['required', 'integer:strict', 'min:0'],
            'data.*.cost_usd' => ['required', 'string', 'regex:/^\d+\.\d{1,9}$/'],
            'total.generations' => ['required', 'integer:strict', 'min:0'],
            'total.cost_usd' => ['required', 'string', 'regex:/^\d+\.\d{1,9}$/'],
        ]);

        if ($validator->fails()) {
            throw new InvalidArgumentException('Pixelforge returned usage without the documented shape: '.$validator->errors()->first());
        }

        /** @var array{data: list<array{date: string, generations: int, cost_usd: string}>, total: array{generations: int, cost_usd: string}} $usage */
        $days = [];

        foreach ($usage['data'] as $day) {
            $days[$day['date']] = PixelforgeBilledData::fromArray($day);
        }

        return new self($days, PixelforgeBilledData::fromArray($usage['total']));
    }

    /**
     * What Pixelforge billed on the day. Pixelforge lists days without usage with zeros, so a day
     * it leaves out counts as zero too.
     */
    public function forDay(string $date): PixelforgeBilledData
    {
        return $this->days[$date] ?? PixelforgeBilledData::zero();
    }
}
