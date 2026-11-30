<?php

namespace App\Actions;

use App\Data\AdminReportData;
use App\Data\DailyReportData;
use App\Data\GenerationTotalsData;
use App\Data\UserTotalsData;
use App\Repositories\GenerationReportRepository;
use Carbon\CarbonImmutable;

final readonly class BuildAdminReport
{
    public function __construct(private GenerationReportRepository $reports) {}

    /**
     * Credit spend, provider costs and profit for each UTC day and each user from the start date
     * to the end date, inclusive, from our own records.
     */
    public function handle(CarbonImmutable $startDate, CarbonImmutable $endDate): AdminReportData
    {
        $usersByDay = $this->reports->totalsByDayAndUser($startDate, $endDate);
        $unsettledByDay = $this->reports->unsettledByDay($startDate, $endDate);

        $days = [];

        for ($day = $endDate->startOfDay(); $day->gte($startDate->startOfDay()); $day = $day->subDay()) {
            $date = $day->toDateString();
            $users = $this->sortBySpend($usersByDay[$date] ?? []);

            $days[] = new DailyReportData(
                date: $date,
                totals: $this->sum($users),
                users: $users,
                unfinished: $unsettledByDay[$date]['unfinished'] ?? 0,
                gaveUp: $unsettledByDay[$date]['gave_up'] ?? 0,
            );
        }

        $users = $this->sortBySpend($this->combineUsers($usersByDay));

        return new AdminReportData(
            startDate: $startDate,
            endDate: $endDate,
            today: CarbonImmutable::today('UTC'),
            totals: $this->sum($users),
            days: $days,
            users: $users,
        );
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
