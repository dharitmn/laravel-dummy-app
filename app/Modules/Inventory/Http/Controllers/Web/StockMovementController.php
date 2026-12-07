<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Inventory;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;

/**
 * The stock ledger (read only).
 */
class StockMovementController extends Controller
{
    use AuthorizesRequests;

    public function index(): View
    {
        $this->authorize('viewAny', Inventory::class);

        return view('inventory.movements');
    }
}
