<?php

namespace Tests\MySql;

use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\MySqlTestCase;

/**
 * Every migration must run on MySQL as well as SQLite (decision A4), and the
 * tables must support row locks for the checkout stock locking (decision A7).
 */
class MigrationsOnMySqlTest extends MySqlTestCase
{
    public function test_all_migrations_ran_on_mysql(): void
    {
        $this->assertSame('mysql', DB::connection()->getDriverName());

        foreach ([
            'users', 'shopper_accounts', 'shopper_password_reset_tokens', 'settings', 'personal_access_tokens',
            'hsn_codes', 'categories', 'brands', 'attributes', 'attribute_values',
            'products', 'product_variants', 'variant_attribute_values', 'product_images',
            'warehouses', 'inventories', 'stock_movements',
            'shopper_addresses', 'carts', 'cart_items', 'wishlists', 'shipping_methods', 'coupons', 'coupon_usages',
            'orders', 'order_items', 'order_addresses', 'order_status_histories',
            'payments', 'payment_webhook_events', 'refunds', 'shipments',
            'banners', 'invoices', 'invoice_sequences',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
    }

    public function test_tables_use_innodb_so_row_locks_work(): void
    {
        $engine = DB::selectOne(
            'SELECT ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            ['shopper_accounts'],
        )->engine;

        $this->assertSame('InnoDB', $engine);
    }

    public function test_select_for_update_runs_inside_a_transaction(): void
    {
        $account = ShopperAccount::factory()->create();

        DB::transaction(function () use ($account) {
            $locked = ShopperAccount::query()->whereKey($account->id)->lockForUpdate()->first();

            $this->assertTrue($locked->is($account));
        });
    }
}
