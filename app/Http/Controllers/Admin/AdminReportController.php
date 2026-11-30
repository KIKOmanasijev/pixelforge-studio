<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildAdminReport;
use App\Actions\ReconcileAdminReport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowAdminReportRequest;
use Inertia\Inertia;
use Inertia\Response;

class AdminReportController extends Controller
{
    /**
     * Show operators credit spend, provider costs and profit per day and user. Our own figures
     * render straight away; the comparison with Pixelforge's usage loads after, as a deferred prop.
     */
    public function __invoke(ShowAdminReportRequest $request, BuildAdminReport $buildAdminReport, ReconcileAdminReport $reconcileAdminReport): Response
    {
        $startDate = $request->startDate();
        $endDate = $request->endDate();

        return Inertia::render('admin/Report', [
            'report' => fn (): array => $buildAdminReport->handle($startDate, $endDate)->toArray(),
            'reconciliation' => Inertia::defer(fn (): array => $reconcileAdminReport->handle($startDate, $endDate)->toArray()),
        ]);
    }
}
