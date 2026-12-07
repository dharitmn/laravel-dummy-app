<?php

namespace Tests\Feature\Catalog;

use App\Models\User;
use App\Modules\Catalog\Enums\ProductStatus;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.4: products, HSN assignment and the publish workflow.
 */
class ProductTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private function payload(array $overrides = [], array $variant = []): array
    {
        return array_replace_recursive([
            'name' => 'Cotton Crew T-shirt',
            'category_id' => Category::factory()->create()->id,
            'hsn_code_id' => HsnCode::query()->firstOrCreate(['code' => '6109'], ['description' => 'T-shirts', 'gst_rate' => '5.00'])->id,
            'description' => 'Soft cotton.',
            'is_featured' => '0',
            'variant' => ['sku' => 'tee-001', 'price' => '499.00', 'mrp' => '599', 'weight_grams' => '180'],
        ], $overrides, ['variant' => $variant]);
    }

    public function test_a_product_is_created_as_a_draft_with_its_first_variant(): void
    {
        $this->actingAs($this->productManager())
            ->post('/catalog/products', $this->payload())
            ->assertSessionHasNoErrors();

        $product = Product::query()->sole();
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame('cotton-crew-t-shirt', $product->slug);
        $this->assertNull($product->published_at);
        $this->assertSame('6109', $product->hsnCode->code);

        $variant = $product->variants()->sole();
        $this->assertSame('TEE-001', $variant->sku);
        $this->assertSame('499.00', $variant->price);
        $this->assertSame('599.00', $variant->mrp);
        $this->assertSame(180, $variant->weight_grams);
    }

    public function test_price_rules_are_enforced(): void
    {
        $this->actingAs($this->productManager());

        $this->post('/catalog/products', $this->payload(variant: ['price' => '0']))->assertSessionHasErrors('variant.price');
        $this->post('/catalog/products', $this->payload(variant: ['price' => '10.999']))->assertSessionHasErrors('variant.price');
        $this->post('/catalog/products', $this->payload(variant: ['price' => '700', 'mrp' => '600']))->assertSessionHasErrors('variant.mrp');

        $this->assertSame(0, Product::query()->count());
    }

    public function test_skus_are_unique_case_insensitively(): void
    {
        ProductVariant::factory()->create(['sku' => 'TEE-001']);

        $this->actingAs($this->productManager())
            ->post('/catalog/products', $this->payload(variant: ['sku' => 'tee-001']))
            ->assertSessionHasErrors('variant.sku');
    }

    public function test_an_inactive_hsn_code_cannot_be_assigned_but_an_existing_one_can_be_kept(): void
    {
        $inactive = HsnCode::factory()->inactive()->create();

        $this->actingAs($this->productManager())
            ->post('/catalog/products', $this->payload(['hsn_code_id' => $inactive->id]))
            ->assertSessionHasErrors('hsn_code_id');

        $product = Product::factory()->withVariant()->create();
        $product->hsnCode->update(['is_active' => false]);

        $this->put("/catalog/products/{$product->id}", [
            'name' => 'Renamed', 'category_id' => $product->category_id, 'hsn_code_id' => $product->hsn_code_id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $product->fresh()->name);
    }

    public function test_the_hsn_code_can_be_changed(): void
    {
        $product = Product::factory()->withVariant()->create();
        $other = HsnCode::factory()->create(['gst_rate' => '18.00']);

        $this->actingAs($this->productManager())->put("/catalog/products/{$product->id}", [
            'name' => $product->name, 'category_id' => $product->category_id, 'hsn_code_id' => $other->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('18.00', $product->fresh()->hsnCode->gst_rate);
    }

    public function test_updating_details_cannot_change_the_status(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->actingAs($this->productManager())->put("/catalog/products/{$product->id}", [
            'name' => $product->name, 'category_id' => $product->category_id, 'hsn_code_id' => $product->hsn_code_id,
            'status' => 'published', 'published_at' => now()->toDateTimeString(),
        ]);

        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
    }

    public function test_a_sellable_product_is_published_then_unpublished_and_archived(): void
    {
        $product = Product::factory()->withVariant()->create();
        $this->actingAs($this->productManager());

        $this->post("/catalog/products/{$product->id}/publish")->assertSessionHas('success');
        $product->refresh();
        $this->assertSame(ProductStatus::Published, $product->status);
        $this->assertNotNull($firstPublished = $product->published_at);
        $this->assertTrue(Product::query()->visible()->whereKey($product->id)->exists());

        $this->post("/catalog/products/{$product->id}/unpublish");
        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        $this->assertFalse(Product::query()->visible()->whereKey($product->id)->exists());

        $this->travel(1)->days();
        $this->post("/catalog/products/{$product->id}/publish");
        $this->assertEquals($firstPublished, $product->fresh()->published_at, 'first publication date is kept');

        $this->post("/catalog/products/{$product->id}/archive");
        $this->assertSame(ProductStatus::Archived, $product->fresh()->status);
    }

    public function test_publishing_is_refused_when_the_product_cannot_be_sold(): void
    {
        $this->actingAs($this->productManager());

        $noActiveVariant = Product::factory()->withVariant(['is_active' => false])->create();
        $hiddenCategory = Product::factory()->withVariant()->create(['category_id' => Category::factory()->inactive()]);
        $inactiveHsn = Product::factory()->withVariant()->create(['hsn_code_id' => HsnCode::factory()->inactive()]);

        foreach ([$noActiveVariant, $hiddenCategory, $inactiveHsn] as $product) {
            $this->post("/catalog/products/{$product->id}/publish")->assertSessionHas('error');
            $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
        }
    }

    public function test_publishing_needs_the_publish_permission(): void
    {
        $this->seedRoles();
        $editor = User::factory()->create()->givePermissionTo(['products.view', 'products.update']);
        $product = Product::factory()->withVariant()->create();

        $this->actingAs($editor)->post("/catalog/products/{$product->id}/publish")->assertForbidden();
        $this->assertSame(ProductStatus::Draft, $product->fresh()->status);
    }

    public function test_deleting_a_product_soft_deletes_it_and_keeps_its_variants(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->actingAs($this->productManager())
            ->delete("/catalog/products/{$product->id}")
            ->assertRedirect('/catalog/products');

        $this->assertSoftDeleted($product);
        $this->assertSame(1, ProductVariant::query()->where('product_id', $product->id)->count());
    }

    public function test_the_workspace_and_list_render(): void
    {
        $product = Product::factory()->withVariant(['sku' => 'FIND-ME', 'price' => '1234567.00'])->create(['name' => 'Searchable Shirt']);
        Product::factory()->withVariant()->create(['name' => 'Other Thing']);

        $this->actingAs($this->productManager());

        $this->get("/catalog/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('FIND-ME')
            ->assertSee('₹12,34,567.00')
            ->assertSee('Publish');

        $this->get('/catalog/products?q=FIND-ME')
            ->assertOk()
            ->assertSee('Searchable Shirt')
            ->assertDontSee('Other Thing');
    }
}
