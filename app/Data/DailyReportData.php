<?php

namespace App\Data;

/**
 * One UTC day of the admin report: our totals for the generations that completed that day,
 * per user and together, next to what Pixelforge billed for the day.
 */
final readonly class DailyReportData
{
    /**
     * @param  list<UserTotalsData>  $users
     * @param  PixelforgeDailyUsageData|null  $pixelforge  Null when Pixelforge's usage could not be loaded.
     */
    public function __construct(
        public string $date,
        public GenerationTotalsData $totals,
        public array $users,
        public ?PixelforgeDailyUsageData $pixelforge,
    ) {}

    public function reconciliation(): ?ReconciliationData
    {
        return $this->pixelforge === null ? null : ReconciliationData::compare($this->totals, $this->pixelforge);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date' => $this->date,
            'totals' => $this->totals->toArray(),
            'users' => array_map(fn (UserTotalsData $user): array => $user->toArray(), $this->users),
            'pixelforge' => $this->pixelforge?->toArray(),
            'reconciliation' => $this->reconciliation()?->toArray(),
        ];
    }
}
