<?php

namespace App\Repositories;

use App\Data\GenerationTotalsData;
use App\Data\UserTotalsData;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;

final class EloquentGenerationReportRepository implements GenerationReportRepository
{
    public function totalsByDayAndUser(CarbonImmutable $startDate, CarbonImmutable $endDate): array
    {
        $rows = Generation::query()
            ->toBase()
            ->leftJoin('users', 'users.id', '=', 'generations.user_id')
            ->whereIn('generations.status', [GenerationStatus::Succeeded, GenerationStatus::Failed])
            ->where('generations.completed_at', '>=', $startDate->startOfDay())
            ->where('generations.completed_at', '<', $endDate->addDay()->startOfDay())
            ->selectRaw('date(generations.completed_at) as completed_on')
            ->addSelect(['generations.user_id', 'users.name as user_name', 'users.email as user_email'])
            ->selectRaw('count(case when generations.status = ? then 1 end) as succeeded', [GenerationStatus::Succeeded->value])
            ->selectRaw('count(case when generations.status = ? then 1 end) as failed', [GenerationStatus::Failed->value])
            ->selectRaw('coalesce(sum(generations.charge), 0) as credit_spend')
            ->selectRaw('coalesce(sum(generations.provider_cost), 0) as provider_cost')
            ->groupByRaw('date(generations.completed_at), generations.user_id, users.name, users.email')
            ->orderBy('completed_on')
            ->orderBy('generations.user_id')
            ->get();

        $usersByDay = [];

        foreach ($rows as $row) {
            $usersByDay[(string) $row->completed_on][] = new UserTotalsData(
                userId: $row->user_id === null ? null : (int) $row->user_id,
                name: $row->user_name,
                email: $row->user_email,
                totals: new GenerationTotalsData(
                    succeeded: (int) $row->succeeded,
                    failed: (int) $row->failed,
                    creditSpend: Money::fromNanodollars((int) $row->credit_spend),
                    providerCost: Money::fromNanodollars((int) $row->provider_cost),
                ),
            );
        }

        return $usersByDay;
    }

    public function unsettledByDay(CarbonImmutable $startDate, CarbonImmutable $endDate): array
    {
        $unfinishedStatuses = [GenerationStatus::Queued, GenerationStatus::Processing];
        $isUnfinished = sprintf("status in ('%s', '%s')", GenerationStatus::Queued->value, GenerationStatus::Processing->value);
        $day = "date(case when {$isUnfinished} then created_at else completed_at end)";

        $rows = Generation::query()
            ->toBase()
            ->where(fn (Builder $query) => $query
                ->whereIn('status', $unfinishedStatuses)
                ->where('created_at', '>=', $startDate->startOfDay())
                ->where('created_at', '<', $endDate->addDay()->startOfDay()))
            ->orWhere(fn (Builder $query) => $query
                ->where('status', GenerationStatus::Failed)
                ->where('error_code', Generation::SUBMISSION_FAILED)
                ->where('completed_at', '>=', $startDate->startOfDay())
                ->where('completed_at', '<', $endDate->addDay()->startOfDay()))
            ->selectRaw("{$day} as day")
            ->selectRaw("count(case when {$isUnfinished} then 1 end) as unfinished")
            ->selectRaw("count(case when not {$isUnfinished} then 1 end) as gave_up")
            ->groupByRaw($day)
            ->orderBy('day')
            ->get();

        $unsettledByDay = [];

        foreach ($rows as $row) {
            $unsettledByDay[(string) $row->day] = ['unfinished' => (int) $row->unfinished, 'gave_up' => (int) $row->gave_up];
        }

        return $unsettledByDay;
    }
}
