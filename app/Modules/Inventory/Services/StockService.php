<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Exceptions\InventoryRuleViolation;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Notifications\LowStockNotification;
use App\Modules\Settings\Services\SettingsService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;

/**
 * The only code that changes stock. Every change:
 * - runs in a transaction and locks the inventory row first (SELECT ... FOR UPDATE), so
 *   two changes to the same variant never overwrite each other (decision A7);
 * - keeps on_hand at zero or above and never below the reserved quantity;
 * - writes one row to the append-only stock_movements ledger;
 * - sends a low-stock alert, after commit, when available stock falls to the threshold.
 *
 * Orders change stock through reserve(), release(), sell() and restock() (Phase 4),
 * which lock several rows in a fixed order and record the order as the reference.
 */
class StockService
{
    /** Permission whose holders receive low-stock alerts (decision A15). */
    public const ALERT_PERMISSION = 'inventory.adjust';

    public const STATUS_IN_STOCK = 'in_stock';

    public const STATUS_LOW = 'low';

    public const STATUS_OUT = 'out';

    public function __construct(protected SettingsService $settings)
    {
    }

    /**
     * Add (positive) or remove (negative) stock by hand.
     */
    public function adjust(
        ProductVariant $variant,
        int $change,
        AdjustmentReason $reason,
        ?string $note = null,
        ?User $user = null,
        ?Warehouse $warehouse = null,
    ): StockMovement {
        if ($change === 0) {
            throw new InventoryRuleViolation('Enter a quantity greater than zero.');
        }

        if ($reason === AdjustmentReason::Other && blank($note)) {
            throw new InventoryRuleViolation('Explain the adjustment in the note when the reason is "Other".');
        }

        /** @var StockMovement */
        return $this->changeOnHand($variant, $warehouse, fn () => $change, $reason, $note, $user);
    }

    /**
     * Record a physical stock count: on_hand becomes the counted quantity. Returns null
     * when the count matches the stock already recorded (nothing is written).
     */
    public function recordCount(
        ProductVariant $variant,
        int $counted,
        ?string $note = null,
        ?User $user = null,
        ?Warehouse $warehouse = null,
    ): ?StockMovement {
        if ($counted < 0) {
            throw new InventoryRuleViolation('A stock count cannot be below zero.');
        }

        return $this->changeOnHand(
            $variant,
            $warehouse,
            fn (Inventory $inventory) => $counted - $inventory->on_hand,
            AdjustmentReason::StockCount,
            $note,
            $user,
        );
    }

    /**
     * Hold stock for an order awaiting online payment: reserved goes up, on_hand does not
     * change. Refuses the whole set if any variant has too little available stock.
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return list<StockMovement>
     */
    public function reserve(array $quantities, Model $reference, ?Warehouse $warehouse = null): array
    {
        return $this->applyOrderMovement(StockMovementType::Reservation, $quantities, $reference, $warehouse);
    }

    /**
     * Give back a reservation (payment failed or expired, or converted into a sale).
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return list<StockMovement>
     */
    public function release(array $quantities, Model $reference, ?Warehouse $warehouse = null): array
    {
        return $this->applyOrderMovement(StockMovementType::Release, $quantities, $reference, $warehouse);
    }

    /**
     * Stock leaves on an order: on_hand goes down. Refuses the whole set if any variant
     * has too little available stock.
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return list<StockMovement>
     */
    public function sell(array $quantities, Model $reference, ?Warehouse $warehouse = null): array
    {
        return $this->applyOrderMovement(StockMovementType::Sale, $quantities, $reference, $warehouse);
    }

    /**
     * Put sold stock back: a cancelled order (Cancellation) or returned goods (Return).
     *
     * @param  array<int, int>  $quantities  variant id => quantity
     * @return list<StockMovement>
     */
    public function restock(array $quantities, Model $reference, StockMovementType $type, ?User $user = null, ?Warehouse $warehouse = null): array
    {
        if (! in_array($type, [StockMovementType::Cancellation, StockMovementType::Return], true)) {
            throw new InventoryRuleViolation('Restocking records a cancellation or a return.');
        }

        return $this->applyOrderMovement($type, $quantities, $reference, $warehouse, $user);
    }

    /**
     * Set the variant's own low-stock threshold; null returns it to the store default.
     */
    public function setThreshold(ProductVariant $variant, ?int $threshold, ?Warehouse $warehouse = null): Inventory
    {
        $this->ensureStockable($variant);
        $warehouse = $this->resolveWarehouse($warehouse);

        if ($threshold !== null && $threshold < 0) {
            throw new InventoryRuleViolation('The low-stock threshold cannot be below zero.');
        }

        return DB::transaction(function () use ($variant, $warehouse, $threshold) {
            $inventory = $this->lockRow($variant, $warehouse);
            $inventory->update(['low_stock_threshold' => $threshold]);

            return $inventory;
        }, 3);
    }

    /**
     * Current stock row without locking, or null when the variant never had stock in the
     * warehouse (which means zero).
     */
    public function find(ProductVariant $variant, ?Warehouse $warehouse = null): ?Inventory
    {
        return Inventory::query()
            ->where('variant_id', $variant->id)
            ->where('warehouse_id', $this->resolveWarehouse($warehouse)->id)
            ->first();
    }

    /**
     * Stock of several variants at once, keyed by variant id. Variants without an
     * inventory row are reported as zero.
     *
     * @param  iterable<ProductVariant>  $variants
     * @return array<int, array{on_hand: int, reserved: int, available: int}>
     */
    public function levelsFor(iterable $variants, ?Warehouse $warehouse = null): array
    {
        $ids = collect($variants)->pluck('id')->all();

        $rows = Inventory::query()
            ->where('warehouse_id', $this->resolveWarehouse($warehouse)->id)
            ->whereIn('variant_id', $ids)
            ->get()
            ->keyBy('variant_id');

        return collect($ids)->mapWithKeys(function (int $id) use ($rows) {
            $row = $rows->get($id);

            return [$id => [
                'on_hand' => $row?->on_hand ?? 0,
                'reserved' => $row?->reserved ?? 0,
                'available' => $row?->available() ?? 0,
            ]];
        })->all();
    }

    /**
     * Store-wide threshold from the inventory.low_stock_threshold setting.
     */
    public function defaultThreshold(): int
    {
        return max(0, (int) $this->settings->get('inventory.low_stock_threshold', 0));
    }

    public function thresholdFor(?Inventory $inventory): int
    {
        return $inventory?->low_stock_threshold ?? $this->defaultThreshold();
    }

    public static function status(int $available, int $threshold): string
    {
        return match (true) {
            $available <= 0 => self::STATUS_OUT,
            $available <= $threshold => self::STATUS_LOW,
            default => self::STATUS_IN_STOCK,
        };
    }

    /**
     * @param  Closure(Inventory): int  $changeFor  computes the on_hand change from the locked row
     */
    protected function changeOnHand(
        ProductVariant $variant,
        ?Warehouse $warehouse,
        Closure $changeFor,
        AdjustmentReason $reason,
        ?string $note,
        ?User $user,
    ): ?StockMovement {
        $this->ensureStockable($variant);
        $warehouse = $this->resolveWarehouse($warehouse);

        if (! $warehouse->is_active) {
            throw new InventoryRuleViolation("The warehouse {$warehouse->name} is inactive.");
        }

        // Three attempts: MySQL may report a deadlock when two requests create the same
        // inventory row at the same moment; Laravel retries the whole transaction.
        return DB::transaction(function () use ($variant, $warehouse, $changeFor, $reason, $note, $user) {
            $inventory = $this->lockRow($variant, $warehouse);
            $change = $changeFor($inventory);

            if ($change === 0) {
                return null;
            }

            $onHand = $inventory->on_hand + $change;

            if ($onHand < 0) {
                throw new InventoryRuleViolation(
                    "Only {$inventory->on_hand} in stock for {$variant->sku}; you cannot remove ".abs($change).'.'
                );
            }

            if ($onHand < $inventory->reserved) {
                throw new InventoryRuleViolation(
                    "{$inventory->reserved} of {$variant->sku} are reserved for orders awaiting payment, so stock cannot go below {$inventory->reserved}."
                );
            }

            $threshold = $this->thresholdFor($inventory);
            $availableBefore = $inventory->available();

            $inventory->on_hand = $onHand;
            $inventory->save();

            $movement = StockMovement::query()->create([
                'variant_id' => $variant->id,
                'warehouse_id' => $warehouse->id,
                'type' => StockMovementType::Adjustment,
                'quantity' => $change,
                'on_hand_after' => $inventory->on_hand,
                'reserved_after' => $inventory->reserved,
                'reason' => $reason,
                'note' => filled($note) ? $note : null,
                'user_id' => $user?->id,
            ]);

            if ($availableBefore > $threshold && $inventory->available() <= $threshold) {
                $available = $inventory->available();
                DB::afterCommit(fn () => $this->sendLowStockAlert($variant, $warehouse, $available, $threshold));
            }

            return $movement;
        }, 3);
    }

    /**
     * Order-driven movements for several variants in one transaction. Rows are locked in
     * ascending variant id order, so two checkouts that share variants cannot deadlock
     * each other (decision A7). Every variant is checked before any row changes.
     *
     * @param  array<int, int>  $quantities  variant id => quantity (positive)
     * @return list<StockMovement>
     */
    protected function applyOrderMovement(
        StockMovementType $type,
        array $quantities,
        Model $reference,
        ?Warehouse $warehouse,
        ?User $user = null,
    ): array {
        $quantities = array_filter($quantities, fn (int $quantity) => $quantity > 0);
        ksort($quantities);

        if ($quantities === []) {
            return [];
        }

        $warehouse = $this->resolveWarehouse($warehouse);
        $variants = ProductVariant::withTrashed()->with('product')->whereIn('id', array_keys($quantities))->get()->keyBy('id');

        return DB::transaction(function () use ($type, $quantities, $reference, $warehouse, $user, $variants) {
            $rows = [];
            foreach ($quantities as $variantId => $quantity) {
                $variant = $variants->get($variantId) ?? throw new InventoryRuleViolation('An item in this order no longer exists.');
                $rows[$variantId] = $this->lockRow($variant, $warehouse);
            }

            foreach ($quantities as $variantId => $quantity) {
                $inventory = $rows[$variantId];
                $variant = $variants->get($variantId);
                $name = trim(($variant->product?->name ?? $variant->sku).' '.($variant->product ? '('.$variant->sku.')' : ''));

                $refused = match ($type) {
                    StockMovementType::Reservation, StockMovementType::Sale => $inventory->available() < $quantity
                        ? ($inventory->available() > 0 ? "Only {$inventory->available()} left in stock for {$name}." : "{$name} is out of stock.")
                        : null,
                    StockMovementType::Release => $inventory->reserved < $quantity
                        ? "Cannot release {$quantity} of {$variant->sku}: only {$inventory->reserved} reserved."
                        : null,
                    default => null,
                };

                if ($refused !== null) {
                    throw new InventoryRuleViolation($refused);
                }
            }

            $movements = [];
            foreach ($quantities as $variantId => $quantity) {
                $inventory = $rows[$variantId];
                $variant = $variants->get($variantId);
                $threshold = $this->thresholdFor($inventory);
                $availableBefore = $inventory->available();

                $change = match ($type) {
                    StockMovementType::Sale => -$quantity,
                    StockMovementType::Release => -$quantity,
                    default => $quantity,
                };

                if (in_array($type, [StockMovementType::Reservation, StockMovementType::Release], true)) {
                    $inventory->reserved += $change;
                } else {
                    $inventory->on_hand += $change;
                }
                $inventory->save();

                $movements[] = StockMovement::query()->create([
                    'variant_id' => $variantId,
                    'warehouse_id' => $warehouse->id,
                    'type' => $type,
                    'quantity' => $change,
                    'on_hand_after' => $inventory->on_hand,
                    'reserved_after' => $inventory->reserved,
                    'reference_type' => $reference->getMorphClass(),
                    'reference_id' => $reference->getKey(),
                    'user_id' => $user?->id,
                ]);

                if ($availableBefore > $threshold && $inventory->available() <= $threshold) {
                    $available = $inventory->available();
                    DB::afterCommit(fn () => $this->sendLowStockAlert($variant, $warehouse, $available, $threshold));
                }
            }

            return $movements;
        }, 3);
    }

    /**
     * Lock the variant's inventory row, creating it (at zero) the first time. The
     * existence check does not lock, so the common case takes no gap lock on MySQL.
     */
    protected function lockRow(ProductVariant $variant, Warehouse $warehouse): Inventory
    {
        $key = ['variant_id' => $variant->id, 'warehouse_id' => $warehouse->id];

        if (Inventory::query()->where($key)->doesntExist()) {
            Inventory::query()->insertOrIgnore([
                ...$key,
                'on_hand' => 0,
                'reserved' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return Inventory::query()->where($key)->lockForUpdate()->firstOrFail();
    }

    protected function ensureStockable(ProductVariant $variant): void
    {
        if ($variant->trashed()) {
            throw new InventoryRuleViolation("Variant {$variant->sku} is deleted; its stock cannot change.");
        }

        if ($variant->product()->withTrashed()->first()?->trashed()) {
            throw new InventoryRuleViolation("The product of {$variant->sku} is deleted; its stock cannot change.");
        }
    }

    protected function resolveWarehouse(?Warehouse $warehouse): Warehouse
    {
        return $warehouse ?? Warehouse::default();
    }

    protected function sendLowStockAlert(ProductVariant $variant, Warehouse $warehouse, int $available, int $threshold): void
    {
        $permissionExists = Permission::query()
            ->where('name', self::ALERT_PERMISSION)
            ->where('guard_name', 'web')
            ->exists();

        if (! $permissionExists) {
            return;
        }

        $recipients = User::permission(self::ALERT_PERMISSION)->where('is_active', true)->get();

        if ($recipients->isEmpty()) {
            return;
        }

        $variant->loadMissing(['product', 'attributeValues.attribute']);

        Notification::send($recipients, new LowStockNotification([
            'variant_id' => $variant->id,
            'variant_uuid' => $variant->uuid,
            'sku' => $variant->sku,
            'product_name' => $variant->product?->name,
            'variant_label' => $variant->label(),
            'warehouse' => $warehouse->name,
            'available' => $available,
            'threshold' => $threshold,
        ]));
    }
}
