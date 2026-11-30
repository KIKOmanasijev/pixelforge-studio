<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Credit spend, provider costs and profit over a date range, for each day and each user,
 * reconciled against what Pixelforge reports it billed.
 */
final readonly class AdminReportData
{
    /**
     * @param  list<DailyReportData>  $days  Every day of the range, newest first.
     * @param  list<UserTotalsData>  $users  Each user's totals over the whole range.
     * @param  PixelforgeUsageData|null  $pixelforge  Null when Pixelforge's usage could not be loaded.
     */
    public function __construct(
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public GenerationTotalsData $totals,
        public array $days,
        public array $users,
        public ?PixelforgeUsageData $pixelforge,
    ) {}

    public function reconciliation(): ?ReconciliationData
    {
        return $this->pixelforge === null ? null : ReconciliationData::compare($this->totals, $this->pixelforge->total);
    }

    /**
     * Amounts are decimal US dollar strings with nine decimals, e.g. "0.046125000".
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'start_date' => $this->startDate->toDateString(),
            'end_date' => $this->endDate->toDateString(),
            'totals' => $this->totals->toArray(),
            'pixelforge_available' => $this->pixelforge !== null,
            'pixelforge' => $this->pixelforge?->total->toArray(),
            'reconciliation' => $this->reconciliation()?->toArray(),
            'days' => array_map(fn (DailyReportData $day): array => $day->toArray(), $this->days),
            'users' => array_map(fn (UserTotalsData $user): array => $user->toArray(), $this->users),
        ];
    }
}
