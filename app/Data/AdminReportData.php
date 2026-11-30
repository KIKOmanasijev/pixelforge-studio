<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * Credit spend, provider costs and profit over a date range, for each day and each user,
 * from our own records. The comparison with Pixelforge is separate: PixelforgeReconciliationData.
 */
final readonly class AdminReportData
{
    /**
     * @param  list<DailyReportData>  $days  Every day of the range, newest first.
     * @param  list<UserTotalsData>  $users  Each user's totals over the whole range.
     */
    public function __construct(
        public CarbonImmutable $startDate,
        public CarbonImmutable $endDate,
        public CarbonImmutable $today,
        public GenerationTotalsData $totals,
        public array $days,
        public array $users,
    ) {}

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
            'today' => $this->today->toDateString(),
            'totals' => $this->totals->toArray(),
            'days' => array_map(fn (DailyReportData $day): array => $day->toArray(), $this->days),
            'users' => array_map(fn (UserTotalsData $user): array => $user->toArray(), $this->users),
        ];
    }
}
