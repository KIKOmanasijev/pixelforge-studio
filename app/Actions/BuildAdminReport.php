<?php

namespace App\Actions;

use App\Data\AdminReportData;
use App\Data\DailyReportData;
use App\Data\GenerationTotalsData;
use App\Data\PixelforgeUsageData;
use App\Data\UserTotalsData;
use App\Facades\Pixelforge;
use App\Repositories\GenerationReportRepository;
use App\Services\Pixelforge\PixelforgeException;
use Carbon\CarbonImmutable;

final readonly class BuildAdminReport
{
    public function __construct(private GenerationReportRepository $reports) {}

    /**
     * Credit spend, provider costs and profit for each UTC day and each user from the start date
     * to the end date, inclusive, next to what Pixelforge billed. If Pixelforge's usage can't be
     * loaded, the report still has our own numbers, without the comparison.
     */
    public function handle(CarbonImmutable $startDate, CarbonImmutable $endDate): AdminReportData
    {
        $usersByDay = $this->reports->totalsByDayAndUser($startDate, $endDate);
        $pixelforge = $this->pixelforgeUsage($startDate, $endDate);

        $days = [];

        for ($day = $endDate->startOfDay(); $day->gte($startDate->startOfDay()); $day = $day->subDay()) {
            $date = $day->toDateString();
            $users = $this->sortBySpend($usersByDay[$date] ?? []);

            $days[] = new DailyReportData(
                date: $date,
                totals: $this->sum($users),
                users: $users,
                pixelforge: $pixelforge?->forDay($date),
            );
        }

        $users = $this->sortBySpend($this->combineUsers($usersByDay));

        return new AdminReportData(
            startDate: $startDate,
            endDate: $endDate,
            totals: $this->sum($users),
            days: $days,
            users: $users,
            pixelforge: $pixelforge,
        );
    }

    private function pixelforgeUsage(CarbonImmutable $startDate, CarbonImmutable $endDate): ?PixelforgeUsageData
    {
        try {
            return Pixelforge::usage($startDate, $endDate);
        } catch (PixelforgeException $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * Each user's totals over every day, with all deleted users together.
     *
     * @param  array<string, list<UserTotalsData>>  $usersByDay
     * @return list<UserTotalsData>
     */
    private function combineUsers(array $usersByDay): array
    {
        $users = [];

        foreach ($usersByDay as $usersOnDay) {
            foreach ($usersOnDay as $user) {
                $key = $user->userId ?? 'deleted';
                $users[$key] = isset($users[$key]) ? $users[$key]->plus($user->totals) : $user;
            }
        }

        return array_values($users);
    }

    /**
     * @param  list<UserTotalsData>  $users
     */
    private function sum(array $users): GenerationTotalsData
    {
        return array_reduce(
            $users,
            fn (GenerationTotalsData $totals, UserTotalsData $user): GenerationTotalsData => $totals->plus($user->totals),
            GenerationTotalsData::zero(),
        );
    }

    /**
     * Biggest spenders first, then by user id, with deleted users last.
     *
     * @param  list<UserTotalsData>  $users
     * @return list<UserTotalsData>
     */
    private function sortBySpend(array $users): array
    {
        usort($users, fn (UserTotalsData $a, UserTotalsData $b): int => $b->totals->creditSpend->nanodollars <=> $a->totals->creditSpend->nanodollars
            ?: ($a->userId ?? PHP_INT_MAX) <=> ($b->userId ?? PHP_INT_MAX));

        return $users;
    }
}
