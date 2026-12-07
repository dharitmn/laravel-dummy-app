<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Project\Http\Resources\ProjectResource;
use App\Modules\Shared\Concerns\ApiResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponses;

    public function __construct(protected DashboardService $dashboard)
    {
    }

    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success([
            'stats' => $this->dashboard->stats($user, (bool) config('crm.api_enabled')),
            'recent_activity' => $this->dashboard->recentActivity($user),
            'upcoming_deadlines' => ProjectResource::collection($this->dashboard->upcomingDeadlines($user, withCrm: (bool) config('crm.api_enabled'))),
        ]);
    }
}
