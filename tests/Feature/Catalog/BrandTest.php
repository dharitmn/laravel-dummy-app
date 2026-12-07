<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.2: brands with an optional logo.
 */
class BrandTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('catalog.image_disk'));
    }

    public function test_a_brand_is_created_with_a_logo(): void
    {
        $this->actingAs($this->productManager())
            ->post('/catalog/brands', ['name' => 'Acme Wear', 'is_active' => '1', 'logo' => UploadedFile::fake()->image('logo.png')])
            ->assertSessionHasNoErrors();

        $brand = Brand::query()->sole();
        $this->assertSame('acme-wear', $brand->slug);
        Storage::disk(config('catalog.image_disk'))->assertExists($brand->logo_path);
    }

    public function test_a_logo_must_be_an_image(): void
    {
        $this->actingAs($this->productManager())
            ->post('/catalog/brands', ['name' => 'Acme', 'logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('logo');
    }

    public function test_replacing_or_removing_the_logo_deletes_the_old_file(): void
    {
        $this->actingAs($this->productManager())
            ->post('/catalog/brands', ['name' => 'Acme', 'logo' => UploadedFile::fake()->image('a.png')]);
        $brand = Brand::query()->sole();
        $first = $brand->logo_path;

        $this->put("/catalog/brands/{$brand->id}", ['name' => 'Acme', 'logo' => UploadedFile::fake()->image('b.png')])
            ->assertSessionHasNoErrors();
        $second = $brand->fresh()->logo_path;
        Storage::disk(config('catalog.image_disk'))->assertMissing($first);
        Storage::disk(config('catalog.image_disk'))->assertExists($second);

        $this->put("/catalog/brands/{$brand->id}", ['name' => 'Acme', 'remove_logo' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($brand->fresh()->logo_path);
        Storage::disk(config('catalog.image_disk'))->assertMissing($second);
    }

    public function test_a_brand_used_by_a_product_cannot_be_deleted(): void
    {
        $brand = Brand::factory()->create();
        Product::factory()->withVariant()->create(['brand_id' => $brand->id]);

        $this->actingAs($this->productManager())
            ->delete("/catalog/brands/{$brand->id}")
            ->assertSessionHas('error');

        $this->assertModelExists($brand);
    }
}
