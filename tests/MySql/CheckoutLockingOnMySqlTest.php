<?php

namespace Tests\MySql;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Checkout\Exceptions\CheckoutRuleViolation;
use App\Modules\Checkout\Services\OrderPlacementService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Order\Models\Order;
use App\Modules\Shared\Exceptions\BusinessRuleViolation;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\PlacesOrders;
use Tests\MySqlTestCase;

/**
 * Phase 4 task 4.7: two shoppers buying the last units. Checkout locks the inventory rows
 * (decision A7), so the second checkout waits for the first and then sees its result
 * instead of selling stock that is gone.
 *
 * A second connection plays the other checkout. Its data must be committed to be seen, so
 * this class turns off the per-test transaction and deletes its rows in tearDown.
 */
class CheckoutLockingOnMySqlTest extends MySqlTestCase
{
    use PlacesOrders;

    /** @var list<string> No wrapping transaction: see the class comment. */
    protected $connectionsToTransact = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.mysql_second' => config('database.connections.mysql')]);
        $this->setUpStore();
    }

    protected function tearDown(): void
    {
        DB::purge('mysql_second');
        DB::statement('SET FOREIGN_KEY_CHECKS = 0');

        foreach ([
            'order_status_histories', 'order_addresses', 'order_items', 'orders', 'coupon_usages', 'cart_items', 'carts',
            'stock_movements', 'inventories', 'product_variants', 'products', 'categories', 'brands', 'hsn_codes',
            'shipping_methods', 'shopper_addresses', 'shopper_accounts', 'activity_log', 'notifications',
        ] as $table) {
            DB::table($table)->delete();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1');

        parent::tearDown();
    }

    private function checkout(): array
    {
        app(\App\Modules\Cart\Services\CartService::class)->add(
            app(\App\Modules\Cart\Services\CartService::class)->findOrCreate($this->shopper, null)[0],
            $this->variant,
            2,
        );

        return app(OrderPlacementService::class)->place($this->shopper, [
            'shipping_address' => $this->address,
            'billing_address' => null,
            'shipping_method' => 'standard',
            'coupon_code' => null,
            'payment' => PaymentChoice::Cod,
        ], 'mysql-lock-'.uniqid(), ['test' => uniqid()]);
    }

    public function test_checkout_waits_for_a_locked_inventory_row(): void
    {
        $other = DB::connection('mysql_second');
        $other->beginTransaction();
        $other->table('inventories')->where('variant_id', $this->variant->id)->lockForUpdate()->first();
        DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            $this->checkout();
            $this->fail('Checkout did not wait for the inventory row lock.');
        } catch (CheckoutRuleViolation $e) {
            // Nothing saved; the shopper is asked to retry (same Idempotency-Key is safe).
            $this->assertSame('Many people are checking out right now. Please try again in a moment.', $e->getMessage());
        } finally {
            $other->rollBack();
            DB::statement('SET SESSION innodb_lock_wait_timeout = 50');
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(10, app(StockService::class)->find($this->variant)->on_hand);
    }

    public function test_the_second_buyer_of_the_last_units_is_refused(): void
    {
        // The other checkout sells 9 of 10 and commits while this one is about to start.
        $other = DB::connection('mysql_second');
        $other->transaction(function () use ($other) {
            $row = $other->table('inventories')->where('variant_id', $this->variant->id)->lockForUpdate()->first();
            $other->table('inventories')->where('id', $row->id)->update(['on_hand' => $row->on_hand - 9]);
        });

        try {
            $this->checkout();
            $this->fail('Sold more than was in stock.');
        } catch (BusinessRuleViolation $e) {
            $this->assertNotSame('', $e->getMessage());
        }

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(1, app(StockService::class)->find($this->variant)->on_hand);
    }

    public function test_one_checkout_succeeds_when_both_fit(): void
    {
        ['order' => $order] = $this->checkout();

        $this->assertTrue($order->exists);
        $this->assertSame(8, app(StockService::class)->find($this->variant)->on_hand);
        $this->assertNotNull(ShopperAccount::query()->find($this->shopper->id));
    }
}
