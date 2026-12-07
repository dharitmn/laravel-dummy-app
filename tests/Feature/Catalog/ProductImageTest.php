<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.4: product images.
 */
class ProductImageTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(config('catalog.image_disk'));
        $this->actingAs($this->productManager());
    }

    public function test_images_are_stored_under_the_product_and_ordered(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->post("/catalog/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('front.jpg'), 'alt' => 'Front'])
            ->assertSessionHas('success');
        $this->post("/catalog/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('back.jpg')]);

        $images = $product->images()->get();
        $this->assertSame([1, 2], $images->pluck('position')->all());
        $this->assertSame('Front', $images->first()->alt);
        $this->assertStringStartsWith("catalog/products/{$product->uuid}/", $images->first()->path);
        Storage::disk(config('catalog.image_disk'))->assertExists($images->first()->path);
    }

    public function test_only_images_within_the_size_limit_are_accepted(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->post("/catalog/products/{$product->id}/images", ['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('image');
        $this->post("/catalog/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('big.jpg')->size(config('catalog.image_max_kb') + 1)])
            ->assertSessionHasErrors('image');

        $this->assertSame(0, $product->images()->count());
    }

    public function test_an_image_can_only_be_tied_to_a_variant_of_the_same_product(): void
    {
        $product = Product::factory()->withVariant()->create();
        $foreignVariant = Product::factory()->withVariant()->create()->variants()->sole();

        $this->post("/catalog/products/{$product->id}/images", [
            'image' => UploadedFile::fake()->image('a.jpg'), 'variant_id' => $foreignVariant->id,
        ])->assertSessionHasErrors('variant_id');

        $own = $product->variants()->sole();
        $this->post("/catalog/products/{$product->id}/images", [
            'image' => UploadedFile::fake()->image('a.jpg'), 'variant_id' => $own->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($own->id, $product->images()->sole()->variant_id);
    }

    public function test_an_image_is_updated_and_deleted_with_its_file(): void
    {
        $product = Product::factory()->withVariant()->create();
        $this->post("/catalog/products/{$product->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')]);
        $image = $product->images()->sole();

        $this->put("/catalog/products/{$product->id}/images/{$image->id}", ['alt' => 'Side view', 'position' => 5, 'variant_id' => ''])
            ->assertSessionHasNoErrors();
        $this->assertSame('Side view', $image->fresh()->alt);
        $this->assertSame(5, $image->fresh()->position);

        $this->delete("/catalog/products/{$product->id}/images/{$image->id}")->assertSessionHas('success');
        $this->assertModelMissing($image);
        Storage::disk(config('catalog.image_disk'))->assertMissing($image->path);
    }

    public function test_image_urls_are_scoped_to_their_product(): void
    {
        $product = Product::factory()->withVariant()->create();
        $other = Product::factory()->withVariant()->create();
        $this->post("/catalog/products/{$other->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')]);
        $foreignImage = $other->images()->sole();

        $this->delete("/catalog/products/{$product->id}/images/{$foreignImage->id}")->assertNotFound();
        $this->assertModelExists($foreignImage);
    }
}
