<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $dashboard)
    {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.index', [
            'stats' => $this->dashboard->stats($user),
            'activity' => $this->dashboard->recentActivity($user),
            'deadlines' => $this->dashboard->upcomingDeadlines($user),
        ]);
    }
}
