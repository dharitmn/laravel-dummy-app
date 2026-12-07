<?php

namespace Tests\MySql;

use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Exceptions\InventoryRuleViolation;
use App\Modules\Inventory\Models\StockMovement;
use App\Modules\Inventory\Models\Warehouse;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\MySqlTestCase;

/**
 * Phase 3 task 3.7: StockService takes a row lock before changing stock, so two changes
 * to the same variant are serialised instead of overwriting each other (decision A7).
 *
 * A second database connection plays the other request. Test data must be committed for
 * that connection to see it, so this class turns off the per-test transaction and
 * deletes its rows in tearDown.
 */
class InventoryLockingOnMySqlTest extends MySqlTestCase
{
    /** @var list<string> No wrapping transaction: see the class comment. */
    protected $connectionsToTransact = [];

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.mysql_second' => config('database.connections.mysql')]);
        $this->stock = app(StockService::class);
    }

    protected function tearDown(): void
    {
        DB::purge('mysql_second');

        foreach ([
            'stock_movements', 'inventories', 'variant_attribute_values', 'product_images',
            'product_variants', 'products', 'categories', 'brands', 'hsn_codes', 'activity_log',
        ] as $table) {
            DB::table($table)->delete();
        }

        parent::tearDown();
    }

    private function variantWithStock(int $quantity): ProductVariant
    {
        $variant = Product::factory()->withVariant()->create()->variants()->sole();
        $this->stock->adjust($variant, $quantity, AdjustmentReason::Received);

        return $variant;
    }

    public function test_an_adjustment_waits_for_a_row_locked_by_another_request(): void
    {
        $variant = $this->variantWithStock(10);

        // The "other request" locks the row and keeps its transaction open.
        $other = DB::connection('mysql_second');
        $other->beginTransaction();
        $other->table('inventories')->where('variant_id', $variant->id)->lockForUpdate()->first();

        DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $this->stock->adjust($variant, -1, AdjustmentReason::Damaged);
            $this->fail('The adjustment did not wait for the row lock.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
        } finally {
            $other->rollBack();
            DB::statement('SET SESSION innodb_lock_wait_timeout = 50');
        }

        $this->assertSame(10, $this->stock->find($variant)->on_hand);
        $this->assertSame(1, StockMovement::query()->where('variant_id', $variant->id)->count());

        // Once the other request finishes, the change goes through.
        $this->stock->adjust($variant, -1, AdjustmentReason::Damaged);
        $this->assertSame(9, $this->stock->find($variant)->on_hand);
    }

    public function test_a_change_made_while_waiting_is_seen_after_the_lock(): void
    {
        $variant = $this->variantWithStock(3);

        // The other request takes 2 units and commits; the next adjustment must start from
        // its result, not from a stale read, and refuse to remove more than is left.
        $other = DB::connection('mysql_second');
        $other->transaction(function () use ($other, $variant) {
            $row = $other->table('inventories')->where('variant_id', $variant->id)->lockForUpdate()->first();
            $other->table('inventories')->where('id', $row->id)->update(['on_hand' => $row->on_hand - 2]);
        });

        try {
            $this->stock->adjust($variant, -2, AdjustmentReason::Damaged);
            $this->fail('Stock went below zero.');
        } catch (InventoryRuleViolation $e) {
            $this->assertStringContainsString('Only 1 in stock', $e->getMessage());
        }
    }

    public function test_one_inventory_row_per_variant_and_warehouse(): void
    {
        $variant = $this->variantWithStock(1);

        $this->expectException(QueryException::class);

        DB::table('inventories')->insert([
            'variant_id' => $variant->id,
            'warehouse_id' => Warehouse::default()->id,
            'on_hand' => 5,
            'reserved' => 0,
        ]);
    }
}
