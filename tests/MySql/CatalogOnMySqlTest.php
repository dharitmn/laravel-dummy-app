<?php

namespace Tests\MySql;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Database\QueryException;
use Tests\MySqlTestCase;

/**
 * Phase 2 catalog behaviour that depends on the MySQL engine.
 */
class CatalogOnMySqlTest extends MySqlTestCase
{
    public function test_prices_keep_exact_decimals(): void
    {
        $variant = ProductVariant::factory()->create(['price' => '1234567.89', 'mrp' => '9999999999.99']);

        $fresh = $variant->fresh();
        $this->assertSame('1234567.89', $fresh->price);
        $this->assertSame('9999999999.99', $fresh->mrp);
    }

    public function test_the_category_tree_foreign_key_blocks_hard_deleting_a_parent(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);

        $this->expectException(QueryException::class);
        $parent->forceDelete();
    }

    public function test_a_product_with_variants_and_values_is_stored(): void
    {
        $product = Product::factory()->withVariant(['sku' => 'MYSQL-1'])->create();

        $this->assertSame('MYSQL-1', $product->variants()->sole()->sku);
    }
}
