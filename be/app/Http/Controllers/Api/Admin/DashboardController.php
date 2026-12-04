<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService
    ) {
    }

    public function stats(Request $request): JsonResponse
    {
        $period = (string) $request->input('period', 'today');
        $startDate = $request->filled('start_date') ? (string) $request->input('start_date') : null;
        $endDate = $request->filled('end_date') ? (string) $request->input('end_date') : null;

        $stats = $this->dashboardService->getStats($period, $startDate, $endDate);

        return $this->successResponse($stats, 'Lấy dữ liệu thống kê dashboard thành công.');
    }
}
