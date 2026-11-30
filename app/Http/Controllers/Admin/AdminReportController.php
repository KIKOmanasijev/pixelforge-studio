<?php

namespace App\Http\Controllers\Admin;

use App\Actions\BuildAdminReport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowAdminReportRequest;
use Inertia\Inertia;
use Inertia\Response;

class AdminReportController extends Controller
{
    /**
     * Show operators credit spend, provider costs and profit per day and user, reconciled against Pixelforge.
     */
    public function __invoke(ShowAdminReportRequest $request, BuildAdminReport $buildAdminReport): Response
    {
        return Inertia::render('admin/Report', [
            'report' => $buildAdminReport->handle($request->startDate(), $request->endDate())->toArray(),
        ]);
    }
}
