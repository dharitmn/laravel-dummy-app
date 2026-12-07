<?php

namespace Tests\MySql;

use App\Modules\Checkout\Enums\PaymentChoice;
use App\Modules\Checkout\Services\OrderPlacementService;
use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Models\InvoiceSequence;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\InvoiceService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\PlacesOrders;
use Tests\MySqlTestCase;

/**
 * Phase 5 task 5.5: invoice numbers are taken under a row lock on invoice_sequences
 * (decision D8), so two invoices issued at the same moment never share a number.
 *
 * A second connection holds the lock. Its data must be committed to be seen, so this class
 * turns off the per-test transaction and deletes its rows in tearDown.
 */
class InvoiceNumberingOnMySqlTest extends MySqlTestCase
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
            'invoices', 'invoice_sequences',
            'order_status_histories', 'order_addresses', 'order_items', 'orders', 'coupon_usages', 'cart_items', 'carts',
            'stock_movements', 'inventories', 'product_variants', 'products', 'categories', 'brands', 'hsn_codes',
            'shipping_methods', 'shopper_addresses', 'shopper_accounts', 'activity_log', 'notifications',
        ] as $table) {
            DB::table($table)->delete();
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1');

        parent::tearDown();
    }

    private function order(): Order
    {
        $carts = app(\App\Modules\Cart\Services\CartService::class);
        $carts->add($carts->findOrCreate($this->shopper, null)[0], $this->variant, 1);

        return app(OrderPlacementService::class)->place($this->shopper, [
            'shipping_address' => $this->address,
            'billing_address' => null,
            'shipping_method' => 'standard',
            'coupon_code' => null,
            'payment' => PaymentChoice::Cod,
        ], 'mysql-invoice-'.uniqid(), ['test' => uniqid()])['order'];
    }

    public function test_issuing_waits_for_the_sequence_lock_and_never_reuses_a_number(): void
    {
        $year = InvoiceService::financialYear(now());
        InvoiceSequence::query()->create(['financial_year' => $year, 'last_number' => 5]);
        $order = $this->order();

        $other = DB::connection('mysql_second');
        $other->beginTransaction();
        $other->table('invoice_sequences')->where('financial_year', $year)->lockForUpdate()->first();
        DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

        try {
            app(InvoiceService::class)->issue($order);
            $this->fail('The invoice was numbered without waiting for the sequence lock.');
        } catch (QueryException) {
            // Lock wait timeout: nothing was written.
        } finally {
            $other->rollBack();
            DB::statement('SET SESSION innodb_lock_wait_timeout = 50');
        }

        $this->assertSame(0, Invoice::query()->count());
        $this->assertSame(5, InvoiceSequence::query()->sole()->last_number);

        $this->assertSame("INV-{$year}-000006", app(InvoiceService::class)->issue($order)->number);
        $this->assertSame("INV-{$year}-000007", app(InvoiceService::class)->issue($this->order())->number);
    }
}
