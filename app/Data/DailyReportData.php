<?php

namespace App\Data;

/**
 * One UTC day of the admin report: our totals for the generations that completed that day,
 * per user and together, and the generations that may not be settled in them yet.
 */
final readonly class DailyReportData
{
    /**
     * @param  list<UserTotalsData>  $users
     * @param  int  $unfinished  Generations created this day that have not finished yet.
     * @param  int  $gaveUp  Generations we gave up submitting this day, which Pixelforge may still have billed.
     */
    public function __construct(
        public string $date,
        public GenerationTotalsData $totals,
        public array $users,
        public int $unfinished,
        public int $gaveUp,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'totals' => $this->totals->toArray(),
            'users' => array_map(fn (UserTotalsData $user): array => $user->toArray(), $this->users),
            'unfinished' => $this->unfinished,
            'gave_up' => $this->gaveUp,
        ];
    }
}
