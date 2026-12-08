<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Inventory\Models\Inventory;
use App\Modules\Inventory\Models\StockMovement;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(config('catalog.image_disk'));
    }

    public function test_it_adds_a_published_catalogue_with_variants_images_and_stock(): void
    {
        $this->seed(DemoCatalogSeeder::class);

        $count = count(DemoCatalogSeeder::products());
        $this->assertGreaterThanOrEqual(40, $count);
        $this->assertSame($count, Product::query()->where('status', ProductStatus::Published)->count());
        $this->assertSame($count, Product::query()->whereHas('images')->count());
        $this->assertSame(0, ProductVariant::query()->where('sku', 'not like', DemoCatalogSeeder::SKU_PREFIX.'%')->count());
        $this->assertSame(0, ProductVariant::query()->whereColumn('mrp', '<', 'price')->count());

        $tee = Product::query()->where('name', 'Classic Crew Neck Cotton T-Shirt')->firstOrFail();
        $this->assertCount(9, $tee->variants);
        Storage::disk(config('catalog.image_disk'))->assertExists($tee->images->first()->path);

        $sku = 'DEMO-TS01-BLACK-M';
        $expected = DemoCatalogSeeder::stockFor($sku);
        $onHand = Inventory::query()->whereHas('variant', fn ($q) => $q->where('sku', $sku))->value('on_hand') ?? 0;
        $this->assertSame($expected, $onHand);
        $this->assertSame(
            ProductVariant::query()->get()->filter(fn ($v) => DemoCatalogSeeder::stockFor($v->sku) > 0)->count(),
            StockMovement::query()->count(),
        );
    }

    public function test_the_storefront_lists_the_demo_products(): void
    {
        $this->seed(DemoCatalogSeeder::class);

        $this->get('/products/'.Product::query()->where('name', 'Assam CTC Strong Tea')->value('slug'))
            ->assertOk()
            ->assertSee('Assam CTC Strong Tea');
    }

    public function test_running_it_again_adds_nothing_and_keeps_existing_hsn_rates(): void
    {
        HsnCode::query()->create(['code' => '6109', 'description' => 'Set by the owner', 'gst_rate' => '12.00', 'is_active' => true]);

        $this->seed(DemoCatalogSeeder::class);
        $products = Product::query()->count();
        $variants = ProductVariant::query()->count();
        $movements = StockMovement::query()->count();

        $this->seed(DemoCatalogSeeder::class);

        $this->assertSame($products, Product::query()->count());
        $this->assertSame($variants, ProductVariant::query()->count());
        $this->assertSame($movements, StockMovement::query()->count());
        $this->assertSame(1, HsnCode::query()->where('code', '6109')->count());
        $this->assertSame('12.00', HsnCode::query()->where('code', '6109')->first()->gst_rate);
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        // Called directly: db:seed would first ask for confirmation in production.
        $this->app->make(DemoCatalogSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertSame(0, Product::query()->count());
    }
}
