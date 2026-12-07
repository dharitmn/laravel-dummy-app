<?php

declare(strict_types=1);

namespace App\Modules\Report\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Report\Http\Requests\SalesReportRequest;
use App\Modules\Report\Services\SalesReportService;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;

/**
 * GET /api/v1/admin/reports/sales?from=YYYY-MM-DD&to=YYYY-MM-DD (reports.view).
 */
class SalesReportController extends Controller
{
    use ApiResponses;

    public function __invoke(SalesReportRequest $request, SalesReportService $reports): JsonResponse
    {
        return $this->success($reports->report($request->from(), $request->to()));
    }
}
