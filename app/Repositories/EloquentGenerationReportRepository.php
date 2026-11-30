<?php

namespace App\Repositories;

use App\Data\GenerationTotalsData;
use App\Data\UserTotalsData;
use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\ValueObjects\Money;
use Carbon\CarbonImmutable;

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
}
