<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.4: variant management rules.
 */
class ProductVariantTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    private Attribute $size;

    private Attribute $colour;

    protected function setUp(): void
    {
        parent::setUp();

        $this->size = Attribute::factory()->create(['name' => 'Size', 'slug' => 'size', 'position' => 1]);
        $this->colour = Attribute::factory()->create(['name' => 'Colour', 'slug' => 'colour', 'position' => 2]);

        foreach (['S', 'M', 'L'] as $value) {
            AttributeValue::factory()->create(['attribute_id' => $this->size->id, 'value' => $value, 'slug' => strtolower($value)]);
        }

        foreach (['Red', 'Blue'] as $value) {
            AttributeValue::factory()->create(['attribute_id' => $this->colour->id, 'value' => $value, 'slug' => strtolower($value)]);
        }

        $this->actingAs($this->productManager());
    }

    private function value(string $value): int
    {
        return AttributeValue::query()->where('value', $value)->value('id');
    }

    /** A product whose first variant is Size S / Red. */
    private function product(): Product
    {
        $product = Product::factory()->withVariant(['sku' => 'TEE-S-RED'])->create();
        $product->variants()->sole()->attributeValues()->sync([$this->value('S'), $this->value('Red')]);

        return $product;
    }

    private function addVariant(Product $product, string $sku, array $values)
    {
        return $this->post("/catalog/products/{$product->id}/variants", [
            'sku' => $sku, 'price' => '499', 'is_active' => '1',
            'attribute_value_ids' => array_map(fn ($value) => $this->value($value), $values),
        ]);
    }

    public function test_a_variant_with_a_new_combination_is_added(): void
    {
        $product = $this->product();

        $this->addVariant($product, 'tee-m-red', ['M', 'Red'])->assertSessionHas('success');

        $variant = $product->variants()->where('sku', 'TEE-M-RED')->sole();
        $this->assertSame('M / Red', $variant->label());
        $this->assertGreaterThan($product->variants()->where('sku', 'TEE-S-RED')->value('position'), $variant->position);
    }

    public function test_a_duplicate_combination_is_refused(): void
    {
        $product = $this->product();

        $this->addVariant($product, 'TEE-DUP', ['S', 'Red'])->assertSessionHas('error');
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_all_variants_use_the_same_attributes(): void
    {
        $product = $this->product();

        $this->addVariant($product, 'TEE-M', ['M'])->assertSessionHas('error');
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_one_value_per_attribute(): void
    {
        $product = $this->product();

        $this->addVariant($product, 'TEE-SM', ['S', 'M'])->assertSessionHas('error');
        $this->assertSame(1, $product->variants()->count());
    }

    public function test_a_product_without_options_cannot_get_a_second_default_variant(): void
    {
        $product = Product::factory()->withVariant()->create();

        $this->addVariant($product, 'SECOND', [])->assertSessionHas('error');
    }

    public function test_the_only_variant_can_change_its_attributes(): void
    {
        $product = Product::factory()->withVariant(['sku' => 'PLAIN'])->create();
        $variant = $product->variants()->sole();

        $this->put("/catalog/products/{$product->id}/variants/{$variant->id}", [
            'sku' => 'PLAIN', 'price' => '100', 'is_active' => '1', 'attribute_value_ids' => [$this->value('L')],
        ])->assertSessionHas('success');

        $this->assertSame('L', $variant->fresh()->label());
        $this->addVariant($product, 'PLAIN-S', ['S'])->assertSessionHas('success');
    }

    public function test_the_last_variant_cannot_be_deleted(): void
    {
        $product = $this->product();
        $variant = $product->variants()->sole();

        $this->delete("/catalog/products/{$product->id}/variants/{$variant->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($variant);
    }

    public function test_a_published_product_keeps_an_active_variant(): void
    {
        $product = $this->product();
        $this->addVariant($product, 'TEE-M-RED', ['M', 'Red']);
        $product->update(['status' => 'published', 'published_at' => now()]);
        [$first, $second] = $product->variants()->get()->all();

        $this->put("/catalog/products/{$product->id}/variants/{$second->id}", [
            'sku' => $second->sku, 'price' => '499', 'is_active' => '0',
            'attribute_value_ids' => [$this->value('M'), $this->value('Red')],
        ])->assertSessionHas('success');

        // $first is now the only active variant: it can be neither deactivated nor deleted.
        $this->put("/catalog/products/{$product->id}/variants/{$first->id}", [
            'sku' => $first->sku, 'price' => '499', 'is_active' => '0',
            'attribute_value_ids' => [$this->value('S'), $this->value('Red')],
        ])->assertSessionHas('error');
        $this->assertTrue($first->fresh()->is_active);

        $this->delete("/catalog/products/{$product->id}/variants/{$first->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($first);

        $this->delete("/catalog/products/{$product->id}/variants/{$second->id}")->assertSessionHas('success');
        $this->assertSoftDeleted($second);
    }

    public function test_variant_urls_are_scoped_to_their_product(): void
    {
        $product = $this->product();
        $foreign = Product::factory()->withVariant()->create()->variants()->sole();

        $this->get("/catalog/products/{$product->id}/variants/{$foreign->id}/edit")->assertNotFound();
        $this->delete("/catalog/products/{$product->id}/variants/{$foreign->id}")->assertNotFound();
    }

    public function test_the_variant_edit_form_renders(): void
    {
        $product = $this->product();
        $variant = $product->variants()->sole();

        $this->get("/catalog/products/{$product->id}/variants/{$variant->id}/edit")
            ->assertOk()->assertSee('TEE-S-RED')->assertSee('Colour');
    }
}
