<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CostMonitoringService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CostController extends Controller
{
    public function __construct(
        protected CostMonitoringService $costMonitoring,
    ) {}

    public function index(Request $request): Response
    {
        $month = $this->costMonitoring->normalizeYearMonth($request->query('month'));
        $search = trim((string) $request->query('q', ''));

        $report = $this->costMonitoring->monthlyReport($month, $search !== '' ? $search : null);

        return Inertia::render('Admin/Costs/Index', [
            'report' => $report,
            'filters' => [
                'month' => $month,
                'q' => $search,
            ],
        ]);
    }
}
