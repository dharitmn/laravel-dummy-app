<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 task 4.2: the public catalog API.
 */
class StorefrontCatalogApiTest extends TestCase
{
    use RefreshDatabase;

    private function sellable(array $product = [], array $variant = [], int $stock = 0): Product
    {
        $model = Product::factory()->published()->withVariant($variant)->create($product);

        if ($stock > 0) {
            app(StockService::class)->adjust($model->variants()->sole(), $stock, AdjustmentReason::Received);
        }

        return $model;
    }

    public function test_only_sellable_products_are_listed(): void
    {
        $visible = $this->sellable(['name' => 'Visible Shirt']);
        Product::factory()->withVariant()->create(['name' => 'Draft Shirt']);
        $this->sellable(['name' => 'Hidden Category', 'category_id' => Category::factory()->inactive()]);
        $this->sellable(['name' => 'Inactive Hsn', 'hsn_code_id' => HsnCode::factory()->inactive()]);
        $this->sellable(['name' => 'Inactive Variant'], ['is_active' => false]);
        $parent = Category::factory()->inactive()->create();
        $this->sellable(['name' => 'Under Hidden Parent', 'category_id' => Category::factory()->create(['parent_id' => $parent->id])]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $visible->uuid)
            ->assertJsonPath('data.0.slug', $visible->slug);
    }

    public function test_product_cards_show_the_lowest_active_price_and_stock(): void
    {
        $product = $this->sellable([], ['price' => '899.00', 'mrp' => '999.00'], stock: 3);
        ProductVariant::factory()->for($product)->create(['price' => '499.00', 'mrp' => '599.00', 'position' => 1]);
        ProductVariant::factory()->for($product)->create(['price' => '99.00', 'is_active' => false, 'position' => 2]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonPath('data.0.price_from', '499.00')
            ->assertJsonPath('data.0.mrp', '599.00')
            ->assertJsonPath('data.0.has_variants', true)
            ->assertJsonPath('data.0.in_stock', true);
    }

    public function test_filters_and_sorting(): void
    {
        $shirts = Category::factory()->create(['slug' => 'shirts']);
        $formal = Category::factory()->create(['slug' => 'formal', 'parent_id' => $shirts->id]);
        $brand = Brand::factory()->create(['slug' => 'acme', 'name' => 'Acme']);

        $cheap = $this->sellable(['name' => 'Cheap Tee', 'category_id' => $shirts->id], ['price' => '200.00'], stock: 2);
        $dear = $this->sellable(['name' => 'Dear Formal', 'category_id' => $formal->id, 'brand_id' => $brand->id, 'is_featured' => true], ['price' => '2000.00']);
        $other = $this->sellable(['name' => 'Mug'], ['price' => '300.00']);

        $ids = fn (string $query) => collect($this->getJson("/api/v1/products{$query}")->assertOk()->json('data'))->pluck('id')->all();

        // A category includes its sub-categories.
        $this->assertEqualsCanonicalizing([$cheap->uuid, $dear->uuid], $ids('?category=shirts'));
        $this->assertSame([$dear->uuid], $ids('?brand=acme'));
        $this->assertSame([$dear->uuid], $ids('?featured=1'));
        $this->assertSame([$cheap->uuid], $ids('?in_stock=1'));
        $this->assertEqualsCanonicalizing([$cheap->uuid, $other->uuid], $ids('?max_price=500'));
        $this->assertSame([$cheap->uuid, $other->uuid, $dear->uuid], $ids('?sort=price_asc'));
        $this->assertSame([$dear->uuid, $other->uuid, $cheap->uuid], $ids('?sort=price_desc'));
        $this->assertSame([], $ids('?category=no-such-category'));
    }

    public function test_search_matches_name_sku_and_brand(): void
    {
        $brand = Brand::factory()->create(['name' => 'Zephyr']);
        $byName = $this->sellable(['name' => 'Linen Kurta']);
        $bySku = $this->sellable(['name' => 'Something'], ['sku' => 'KRT-001']);
        $byBrand = $this->sellable(['name' => 'Other', 'brand_id' => $brand->id]);

        $ids = fn (string $q) => collect($this->getJson('/api/v1/products/search?q='.$q)->assertOk()->json('data'))->pluck('id')->all();

        $this->assertSame([$byName->uuid], $ids('kurta'));
        $this->assertSame([$bySku->uuid], $ids('KRT-0'));
        $this->assertSame([$byBrand->uuid], $ids('zephyr'));

        $this->getJson('/api/v1/products/search')->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->getJson('/api/v1/products?sort=random&per_page=500&min_price=10&max_price=5')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort', 'per_page', 'max_price']);
    }

    public function test_product_detail_shows_active_variants_options_and_stock(): void
    {
        config(['shop.max_quantity_per_line' => 10]);
        $colour = Attribute::query()->create(['name' => 'Colour', 'slug' => 'colour', 'position' => 0]);
        $red = $colour->values()->create(['value' => 'Red', 'slug' => 'red', 'position' => 0]);
        $blue = $colour->values()->create(['value' => 'Blue', 'slug' => 'blue', 'position' => 1]);
        $green = $colour->values()->create(['value' => 'Green', 'slug' => 'green', 'position' => 2]);

        $product = $this->sellable(['hsn_code_id' => HsnCode::factory()->create(['code' => '6109', 'gst_rate' => '5.00'])], ['price' => '500.00'], stock: 25);
        $first = $product->variants()->sole();
        $first->attributeValues()->attach($red);
        $second = ProductVariant::factory()->for($product)->create(['position' => 1]);
        $second->attributeValues()->attach($blue);
        $hidden = ProductVariant::factory()->for($product)->create(['position' => 2, 'is_active' => false]);
        $hidden->attributeValues()->attach($green);

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.id', $product->uuid)
            ->assertJsonPath('data.tax.hsn_code', '6109')
            ->assertJsonPath('data.tax.gst_rate', '5.00')
            ->assertJsonPath('data.tax.prices_include_gst', true)
            ->assertJsonCount(2, 'data.variants')
            ->assertJsonPath('data.options.0.attribute', 'Colour')
            ->assertJsonPath('data.options.0.values', ['Red', 'Blue'])
            ->assertJsonPath('data.variants.0.id', $first->uuid)
            ->assertJsonPath('data.variants.0.label', 'Red')
            ->assertJsonPath('data.variants.0.price', '500.00')
            ->assertJsonPath('data.variants.0.in_stock', true)
            ->assertJsonPath('data.variants.0.max_quantity', 10)
            ->assertJsonPath('data.variants.1.in_stock', false)
            ->assertJsonPath('data.variants.1.max_quantity', 0);
    }

    public function test_a_product_that_is_not_sellable_is_not_found(): void
    {
        $draft = Product::factory()->withVariant()->create();

        $this->getJson("/api/v1/products/{$draft->slug}")->assertNotFound()->assertJsonPath('success', false);
        $this->getJson('/api/v1/products/no-such-product')->assertNotFound();
    }

    public function test_categories_are_returned_as_a_tree_of_active_categories(): void
    {
        $top = Category::factory()->create(['name' => 'Clothing', 'slug' => 'clothing', 'position' => 0]);
        Category::factory()->create(['name' => 'Shirts', 'slug' => 'shirts', 'parent_id' => $top->id]);
        Category::factory()->inactive()->create(['slug' => 'hidden', 'parent_id' => $top->id]);
        $hiddenTop = Category::factory()->inactive()->create(['slug' => 'hidden-top', 'position' => 1]);
        Category::factory()->create(['slug' => 'orphan', 'parent_id' => $hiddenTop->id]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'clothing')
            ->assertJsonCount(1, 'data.0.children')
            ->assertJsonPath('data.0.children.0.slug', 'shirts');
    }

    public function test_brands_lists_active_brands(): void
    {
        Brand::factory()->create(['name' => 'Acme', 'slug' => 'acme']);
        Brand::factory()->create(['name' => 'Gone', 'is_active' => false]);

        $this->getJson('/api/v1/brands')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'acme');
    }

    public function test_home_returns_categories_featured_and_new_arrivals(): void
    {
        Category::factory()->create(['slug' => 'clothing']);
        $featured = $this->sellable(['is_featured' => true]);
        $plain = $this->sellable();

        $response = $this->getJson('/api/v1/home')->assertOk();

        $this->assertSame([$featured->uuid], collect($response->json('data.featured'))->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$featured->uuid, $plain->uuid], collect($response->json('data.new_arrivals'))->pluck('id')->all());
        $this->assertContains('clothing', collect($response->json('data.categories'))->pluck('slug')->all());
    }

    public function test_the_catalog_needs_no_account(): void
    {
        $this->sellable();

        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson('/api/v1/home')->assertOk();
    }
}
