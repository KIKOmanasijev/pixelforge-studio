<?php

namespace App\Repositories;

use App\Data\UserTotalsData;
use Carbon\CarbonImmutable;

interface GenerationReportRepository
{
    /**
     * Each user's totals for the generations that finished (succeeded or failed) on each UTC day
     * from the start date to the end date, inclusive. A generation counts on the day it completed,
     * as Pixelforge bills it, not the day it was created. Unfinished generations have no charge yet,
     * so they are left out. Generations of deleted users are grouped under a null user.
     *
     * @return array<string, list<UserTotalsData>> Keyed by date (Y-m-d); days without finished generations are missing.
     */
    public function totalsByDayAndUser(CarbonImmutable $startDate, CarbonImmutable $endDate): array;
}
