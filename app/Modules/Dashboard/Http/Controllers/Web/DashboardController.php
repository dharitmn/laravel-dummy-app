<?php

declare(strict_types=1);

namespace App\Modules\Dashboard\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockLevelQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboard,
        protected StockLevelQuery $stockLevels,
    ) {
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard.index', [
            'stats' => $this->dashboard->stats($user, (bool) config('crm.web_enabled')),
            'activity' => $this->dashboard->recentActivity($user),
            'deadlines' => $this->dashboard->upcomingDeadlines($user, withCrm: (bool) config('crm.web_enabled')),
            // Low and out-of-stock counts; null for users without inventory.view.
            'stock' => $user->can('viewAny', Inventory::class) ? $this->stockLevels->summary(Warehouse::default()) : null,
        ]);
    }
}
