<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Http\Requests\StoreStockAdjustmentRequest;
use App\Modules\Inventory\Http\Requests\UpdateStockThresholdRequest;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Stock levels and manual adjustments, on the default warehouse (decision D6).
 */
class StockController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected StockService $stock)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Inventory::class);

        return view('inventory.index', ['warehouse' => Warehouse::default()]);
    }

    public function show(ProductVariant $variant): View
    {
        $this->authorize('viewAny', Inventory::class);

        $variant->load(['product' => fn ($query) => $query->withTrashed(), 'attributeValues.attribute']);
        $warehouse = Warehouse::default();
        $inventory = $this->stock->find($variant, $warehouse);

        return view('inventory.show', [
            'variant' => $variant,
            'warehouse' => $warehouse,
            'inventory' => $inventory,
            'threshold' => $this->stock->thresholdFor($inventory),
            'defaultThreshold' => $this->stock->defaultThreshold(),
            'reasons' => collect(AdjustmentReason::options())->except(AdjustmentReason::StockCount->value)->all(),
            'movements' => StockMovement::query()
                ->with('user:id,name')
                ->where('variant_id', $variant->id)
                ->where('warehouse_id', $warehouse->id)
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }

    public function adjust(StoreStockAdjustmentRequest $request, ProductVariant $variant): RedirectResponse
    {
        $data = $request->validated();
        $quantity = (int) $data['quantity'];
        $note = $data['note'] ?? null;
        $user = $request->user();

        if ($data['mode'] === 'count') {
            $movement = $this->stock->recordCount($variant, $quantity, $note, $user);

            $message = $movement === null
                ? "The count matches the recorded stock of {$variant->sku}; nothing changed."
                : "Stock count saved: {$variant->sku} now has {$movement->on_hand_after} on hand.";
        } else {
            $change = $data['mode'] === 'remove' ? -$quantity : $quantity;
            $movement = $this->stock->adjust($variant, $change, AdjustmentReason::from($data['reason']), $note, $user);

            $message = "Stock adjusted: {$variant->sku} now has {$movement->on_hand_after} on hand.";
        }

        return redirect()->route('inventory.variants.show', $variant)->with('success', $message);
    }

    public function threshold(UpdateStockThresholdRequest $request, ProductVariant $variant): RedirectResponse
    {
        $threshold = $request->validated('low_stock_threshold');
        $this->stock->setThreshold($variant, $threshold === null ? null : (int) $threshold);

        $message = $threshold === null
            ? "{$variant->sku} now uses the store's default low-stock threshold."
            : "Low-stock threshold of {$variant->sku} set to {$threshold}.";

        return redirect()->route('inventory.variants.show', $variant)->with('success', $message);
    }
}
