<?php

namespace Tests\Feature\Storefront;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Enums\AdjustmentReason;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Marketing\Models\Banner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 6.3: storefront catalog pages at the site root (decision D10).
 */
class CatalogPagesTest extends TestCase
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

    public function test_the_home_page_shows_banners_categories_featured_and_new_products(): void
    {
        $category = Category::factory()->create(['name' => 'Kitchen', 'slug' => 'kitchen']);
        $this->sellable(['name' => 'Steel Bottle', 'category_id' => $category->id, 'is_featured' => true], ['price' => '450.00'], stock: 4);
        $this->sellable(['name' => 'Plain Mug']);
        Product::factory()->withVariant()->create(['name' => 'Secret Draft']);
        Banner::factory()->create(['title' => 'Diwali Sale', 'is_active' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Diwali Sale')
            ->assertSee('Shop by category')
            ->assertSee('href="'.route('shop.categories.show', 'kitchen').'"', false)
            ->assertSee('Featured')
            ->assertSee('Steel Bottle')
            ->assertSee('Plain Mug')
            ->assertSee('₹450.00')
            ->assertDontSee('Secret Draft')
            ->assertSee('<link rel="canonical" href="'.route('shop.home').'">', false);
    }

    public function test_the_home_page_works_with_an_empty_catalog(): void
    {
        $this->get('/')->assertOk()->assertSee('Products are on their way');
    }

    public function test_the_listing_searches_filters_sorts_and_paginates(): void
    {
        $brand = Brand::factory()->create(['slug' => 'acme', 'name' => 'Acme']);
        $this->sellable(['name' => 'Cotton Shirt', 'brand_id' => $brand->id], ['price' => '900.00'], stock: 2);
        $this->sellable(['name' => 'Linen Shirt'], ['price' => '1500.00']);
        $this->sellable(['name' => 'Coffee Mug'], ['price' => '250.00'], stock: 1);

        $this->get('/products')->assertOk()
            ->assertSee('All products')
            ->assertSee('3 products')
            ->assertSee('<link rel="canonical" href="'.route('shop.products.index').'">', false)
            ->assertDontSee('name="robots"', false);

        $this->get('/products?q=shirt')->assertOk()
            ->assertSee('Results for &quot;shirt&quot;', false)
            ->assertSee('Cotton Shirt')->assertSee('Linen Shirt')->assertDontSee('Coffee Mug')
            ->assertSee('<meta name="robots" content="noindex">', false);

        $this->get('/products?brand=acme')->assertOk()->assertSee('Cotton Shirt')->assertDontSee('Linen Shirt');
        $this->get('/products?in_stock=1')->assertOk()->assertSee('Cotton Shirt')->assertDontSee('Linen Shirt');
        $this->get('/products?min_price=1000')->assertOk()->assertSee('Linen Shirt')->assertDontSee('Coffee Mug');
        $this->get('/products?sort=price_asc')->assertOk()->assertSeeInOrder(['Coffee Mug', 'Cotton Shirt', 'Linen Shirt']);
        $this->get('/products?sort=price_desc')->assertOk()->assertSeeInOrder(['Linen Shirt', 'Cotton Shirt', 'Coffee Mug']);

        $this->get('/products?per_page=2&sort=name')->assertOk()->assertSee('Coffee Mug')->assertDontSee('Linen Shirt');
        $this->get('/products?per_page=2&sort=name&page=2')->assertOk()
            ->assertSee('Linen Shirt')
            ->assertSee('<link rel="canonical" href="'.route('shop.products.index').'?page=2">', false);
    }

    public function test_invalid_filters_are_ignored_rather_than_rejected(): void
    {
        $this->sellable(['name' => 'Coffee Mug']);

        $this->get('/products?sort=cheapest&min_price=abc&q=x&per_page=9999')
            ->assertOk()
            ->assertSee('Coffee Mug');
    }

    public function test_a_category_page_lists_its_products_and_sub_categories(): void
    {
        $shirts = Category::factory()->create(['name' => 'Shirts', 'slug' => 'shirts', 'description' => 'Shirts for every day.']);
        $formal = Category::factory()->create(['name' => 'Formal', 'slug' => 'formal', 'parent_id' => $shirts->id]);
        $this->sellable(['name' => 'Oxford Shirt', 'category_id' => $formal->id]);
        $this->sellable(['name' => 'Tee', 'category_id' => $shirts->id]);
        $this->sellable(['name' => 'Coffee Mug']);

        $this->get('/categories/shirts')->assertOk()
            ->assertSee('Shirts for every day.')
            ->assertSee('Oxford Shirt')->assertSee('Tee')->assertDontSee('Coffee Mug')
            ->assertSee('href="'.route('shop.categories.show', 'formal').'"', false)
            ->assertSee('<link rel="canonical" href="'.route('shop.categories.show', 'shirts').'">', false);

        $this->get('/categories/formal')->assertOk()->assertSee('Oxford Shirt')->assertDontSee('>Tee<', false);
    }

    public function test_hidden_categories_are_not_found(): void
    {
        Category::factory()->inactive()->create(['slug' => 'retired']);
        $parent = Category::factory()->inactive()->create();
        Category::factory()->create(['slug' => 'orphan', 'parent_id' => $parent->id]);

        $this->get('/categories/retired')->assertNotFound();
        $this->get('/categories/orphan')->assertNotFound();
        $this->get('/categories/nope')->assertNotFound();
    }

    public function test_the_product_page_has_seo_metadata_and_structured_data(): void
    {
        $brand = Brand::factory()->create(['name' => 'Acme']);
        $product = $this->sellable(
            ['name' => 'Cotton Shirt', 'slug' => 'cotton-shirt', 'brand_id' => $brand->id, 'description' => "Soft cotton.\nMachine wash."],
            ['price' => '900.00', 'mrp' => '1200.00', 'sku' => 'SHIRT-M'],
            stock: 3,
        );
        ProductVariant::factory()->for($product)->create(['price' => '950.00', 'sku' => 'SHIRT-L', 'position' => 1]);

        $response = $this->get('/products/cotton-shirt')->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('Cotton Shirt')
            ->assertSee('Soft cotton.<br />', false)
            ->assertSee('<link rel="canonical" href="'.route('shop.products.show', 'cotton-shirt').'">', false)
            ->assertSee('<meta name="description" content="Soft cotton.', false)
            ->assertSee('₹900.00')
            ->assertSee('In stock')
            ->assertSee('SHIRT-L', false);

        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $response->getContent(), $match);
        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('Product', $data['@type']);
        $this->assertSame('Cotton Shirt', $data['name']);
        $this->assertSame('Acme', $data['brand']['name']);
        $this->assertSame('AggregateOffer', $data['offers']['@type']);
        $this->assertSame('INR', $data['offers']['priceCurrency']);
        $this->assertSame('900.00', $data['offers']['lowPrice']);
        $this->assertSame('950.00', $data['offers']['highPrice']);
        $this->assertSame('https://schema.org/InStock', $data['offers']['offers'][0]['availability']);
        $this->assertSame('https://schema.org/OutOfStock', $data['offers']['offers'][1]['availability']);
    }

    public function test_structured_data_cannot_break_out_of_its_script_tag(): void
    {
        $this->sellable(['name' => 'Evil </script><script>alert(1)</script>', 'slug' => 'evil']);

        $this->get('/products/evil')->assertOk()->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_products_shoppers_cannot_buy_are_not_found(): void
    {
        Product::factory()->withVariant()->create(['slug' => 'draft-shirt']);
        $this->sellable(['slug' => 'no-variants'], ['is_active' => false]);
        $this->sellable(['slug' => 'hidden-category', 'category_id' => Category::factory()->inactive()]);

        $this->get('/products/draft-shirt')->assertNotFound();
        $this->get('/products/no-variants')->assertNotFound();
        $this->get('/products/hidden-category')->assertNotFound();
        $this->get('/products/missing')->assertNotFound();
    }

    public function test_the_header_lists_top_level_categories_on_every_storefront_page(): void
    {
        Category::factory()->create(['name' => 'Garden Tools', 'slug' => 'garden-tools']);

        $this->get('/login')->assertOk()
            ->assertSee('href="'.route('shop.categories.show', 'garden-tools').'"', false)
            ->assertSee('Garden Tools');
    }

    public function test_catalog_urls_do_not_collide_with_admin_or_api_routes(): void
    {
        $this->assertSame(url('/products'), route('shop.products.index'));
        $this->assertSame(url('/admin/products'), route('catalog.products.index'));
        $this->assertSame(url('/api/v1/products'), route('api.shop.products.index'));
        $this->assertSame('shop.products.show', app('router')->getRoutes()->match(request()->create('/products/anything'))->getName());
    }
}
