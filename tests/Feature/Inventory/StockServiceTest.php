<?php

namespace Tests\Feature\Inventory;

use App\Models\User;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Enums\StockMovementType;
use App\Modules\Inventory\Exceptions\InventoryRuleViolation;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/**
 * Phase 3 tasks 3.1 and 3.2: warehouses, inventories and the stock ledger.
 */
class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stock = app(StockService::class);
    }

    private function variant(): ProductVariant
    {
        return Product::factory()->withVariant()->create()->variants()->sole();
    }

    public function test_the_migration_creates_one_default_warehouse(): void
    {
        $this->assertSame(1, Warehouse::query()->count());
        $this->assertSame('MAIN', Warehouse::default()->code);
        $this->assertTrue(Warehouse::default()->is_active);
    }

    public function test_adding_stock_creates_the_row_and_a_ledger_entry(): void
    {
        $variant = $this->variant();
        $user = User::factory()->create();

        $movement = $this->stock->adjust($variant, 12, AdjustmentReason::Received, 'Invoice 42', $user);

        $inventory = $this->stock->find($variant);
        $this->assertSame(12, $inventory->on_hand);
        $this->assertSame(0, $inventory->reserved);
        $this->assertSame(Warehouse::default()->id, $inventory->warehouse_id);

        $this->assertSame(StockMovementType::Adjustment, $movement->type);
        $this->assertSame(AdjustmentReason::Received, $movement->reason);
        $this->assertSame(12, $movement->quantity);
        $this->assertSame(12, $movement->on_hand_after);
        $this->assertSame(0, $movement->reserved_after);
        $this->assertSame('Invoice 42', $movement->note);
        $this->assertSame($user->id, $movement->user_id);
    }

    public function test_every_change_is_recorded_and_the_ledger_adds_up(): void
    {
        $variant = $this->variant();

        $this->stock->adjust($variant, 10, AdjustmentReason::Received);
        $this->stock->adjust($variant, -3, AdjustmentReason::Damaged);
        $this->stock->adjust($variant, 5, AdjustmentReason::Received);

        $this->assertSame(12, $this->stock->find($variant)->on_hand);
        $this->assertSame(12, (int) StockMovement::query()->where('variant_id', $variant->id)->sum('quantity'));
        $this->assertSame([10, 7, 12], StockMovement::query()->orderBy('id')->pluck('on_hand_after')->all());
        $this->assertSame(1, Inventory::query()->count());
    }

    public function test_stock_never_goes_below_zero(): void
    {
        $variant = $this->variant();
        $this->stock->adjust($variant, 2, AdjustmentReason::Received);

        try {
            $this->stock->adjust($variant, -3, AdjustmentReason::Lost);
            $this->fail('Removing more than on hand was allowed.');
        } catch (InventoryRuleViolation $e) {
            $this->assertStringContainsString('Only 2 in stock', $e->getMessage());
        }

        $this->assertSame(2, $this->stock->find($variant)->on_hand);
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_removing_from_a_variant_without_stock_is_refused(): void
    {
        $this->expectException(InventoryRuleViolation::class);

        $this->stock->adjust($this->variant(), -1, AdjustmentReason::Lost);
    }

    public function test_stock_never_goes_below_the_reserved_quantity(): void
    {
        $variant = $this->variant();
        $this->stock->adjust($variant, 10, AdjustmentReason::Received);
        // Reservations are written by checkout in Phase 4; set one up directly here.
        Inventory::query()->where('variant_id', $variant->id)->update(['reserved' => 4]);

        $this->expectException(InventoryRuleViolation::class);
        $this->expectExceptionMessage('reserved');

        $this->stock->adjust($variant, -7, AdjustmentReason::Damaged);
    }

    public function test_a_zero_change_is_refused(): void
    {
        $this->expectException(InventoryRuleViolation::class);

        $this->stock->adjust($this->variant(), 0, AdjustmentReason::Received);
    }

    public function test_the_other_reason_needs_a_note(): void
    {
        $variant = $this->variant();

        try {
            $this->stock->adjust($variant, 1, AdjustmentReason::Other, '  ');
            $this->fail('An "other" adjustment without a note was allowed.');
        } catch (InventoryRuleViolation) {
            $this->assertSame(0, StockMovement::query()->count());
        }

        $this->stock->adjust($variant, 1, AdjustmentReason::Other, 'Found in the back room');
        $this->assertSame(1, $this->stock->find($variant)->on_hand);
    }

    public function test_a_stock_count_sets_on_hand_and_records_the_difference(): void
    {
        $variant = $this->variant();
        $this->stock->adjust($variant, 10, AdjustmentReason::Received);

        $movement = $this->stock->recordCount($variant, 7, 'Monthly count');

        $this->assertSame(-3, $movement->quantity);
        $this->assertSame(7, $movement->on_hand_after);
        $this->assertSame(AdjustmentReason::StockCount, $movement->reason);
        $this->assertSame(7, $this->stock->find($variant)->on_hand);
    }

    public function test_a_matching_stock_count_writes_nothing(): void
    {
        $variant = $this->variant();
        $this->stock->adjust($variant, 5, AdjustmentReason::Received);

        $this->assertNull($this->stock->recordCount($variant, 5));
        $this->assertSame(1, StockMovement::query()->count());
    }

    public function test_a_negative_stock_count_is_refused(): void
    {
        $this->expectException(InventoryRuleViolation::class);

        $this->stock->recordCount($this->variant(), -1);
    }

    public function test_deleted_variants_and_products_cannot_change_stock(): void
    {
        $variant = $this->variant();
        $variant->delete();

        try {
            $this->stock->adjust($variant, 1, AdjustmentReason::Received);
            $this->fail('Stock of a deleted variant changed.');
        } catch (InventoryRuleViolation $e) {
            $this->assertStringContainsString('deleted', $e->getMessage());
        }

        $other = $this->variant();
        $other->product->delete();

        $this->expectException(InventoryRuleViolation::class);
        $this->stock->adjust($other->fresh(), 1, AdjustmentReason::Received);
    }

    public function test_an_inactive_warehouse_cannot_change_stock(): void
    {
        $warehouse = Warehouse::factory()->create(['is_active' => false]);

        $this->expectException(InventoryRuleViolation::class);

        $this->stock->adjust($this->variant(), 1, AdjustmentReason::Received, warehouse: $warehouse);
    }

    public function test_stock_is_kept_per_warehouse(): void
    {
        $variant = $this->variant();
        $second = Warehouse::factory()->create();

        $this->stock->adjust($variant, 4, AdjustmentReason::Received);
        $this->stock->adjust($variant, 9, AdjustmentReason::Received, warehouse: $second);

        $this->assertSame(4, $this->stock->find($variant)->on_hand);
        $this->assertSame(9, $this->stock->find($variant, $second)->on_hand);
        $this->assertSame([$variant->id => ['on_hand' => 4, 'reserved' => 0, 'available' => 4]], $this->stock->levelsFor([$variant]));
    }

    public function test_variants_without_stock_report_zero(): void
    {
        $variant = $this->variant();

        $this->assertNull($this->stock->find($variant));
        $this->assertSame([$variant->id => ['on_hand' => 0, 'reserved' => 0, 'available' => 0]], $this->stock->levelsFor([$variant]));
    }

    public function test_the_ledger_is_append_only(): void
    {
        $variant = $this->variant();
        $movement = $this->stock->adjust($variant, 3, AdjustmentReason::Received);

        try {
            $movement->update(['quantity' => 30]);
            $this->fail('A stock movement was updated.');
        } catch (LogicException) {
        }

        $this->expectException(LogicException::class);
        $movement->delete();
    }

    public function test_thresholds_fall_back_to_the_store_setting(): void
    {
        $variant = $this->variant();
        app(SettingsService::class)->update(['inventory.low_stock_threshold' => 8]);

        $this->assertSame(8, $this->stock->defaultThreshold());
        $this->assertSame(8, $this->stock->thresholdFor(null));

        $inventory = $this->stock->setThreshold($variant, 2);
        $this->assertSame(2, $this->stock->thresholdFor($inventory));

        $inventory = $this->stock->setThreshold($variant, null);
        $this->assertSame(8, $this->stock->thresholdFor($inventory));
        $this->assertSame(0, StockMovement::query()->count(), 'a threshold change is not a stock movement');
    }

    public function test_the_store_threshold_setting_is_added_by_the_migration(): void
    {
        $this->assertSame(5, app(SettingsService::class)->get('inventory.low_stock_threshold'));
    }

    public function test_status_follows_available_stock_and_threshold(): void
    {
        $this->assertSame(StockService::STATUS_OUT, StockService::status(0, 5));
        $this->assertSame(StockService::STATUS_LOW, StockService::status(5, 5));
        $this->assertSame(StockService::STATUS_IN_STOCK, StockService::status(6, 5));
        $this->assertSame(StockService::STATUS_OUT, StockService::status(0, 0));
        $this->assertSame(StockService::STATUS_IN_STOCK, StockService::status(1, 0));
    }
}
