<?php

namespace App\Actions;

use App\Data\PixelforgeReconciliationData;
use App\Data\ReconciliationData;
use App\Facades\Pixelforge;
use App\Services\Pixelforge\PixelforgeException;
use Carbon\CarbonImmutable;

final readonly class ReconcileAdminReport
{
    public function __construct(private BuildAdminReport $buildAdminReport) {}

    /**
     * Compare our provider costs for each UTC day from the start date to the end date, inclusive,
     * with what Pixelforge billed for it. If Pixelforge's usage can't be loaded, say why.
     */
    public function handle(CarbonImmutable $startDate, CarbonImmutable $endDate): PixelforgeReconciliationData
    {
        try {
            $usage = Pixelforge::usage($startDate, $endDate);
        } catch (PixelforgeException $exception) {
            report($exception);

            return PixelforgeReconciliationData::failed($this->failureReason($exception));
        }

        $report = $this->buildAdminReport->handle($startDate, $endDate);
        $days = [];

        foreach ($report->days as $day) {
            $days[$day->date] = new ReconciliationData($day->totals, $usage->forDay($day->date));
        }

        return PixelforgeReconciliationData::loaded(new ReconciliationData($report->totals, $usage->total), $days);
    }

    /**
     * @return 'invalid_api_key'|'rate_limited'|'invalid_response'|'unavailable'|'rejected'
     */
    private function failureReason(PixelforgeException $exception): string
    {
        return match (true) {
            $exception->errorCode === 'invalid_api_key' => 'invalid_api_key',
            $exception->status === 429 => 'rate_limited',
            $exception->errorCode === PixelforgeException::INVALID_RESPONSE => 'invalid_response',
            $exception->isRetryable() => 'unavailable',
            default => 'rejected',
        };
    }
}
