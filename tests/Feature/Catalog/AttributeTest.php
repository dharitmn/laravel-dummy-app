<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.3: attributes and their values.
 */
class AttributeTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_an_attribute_and_its_values_are_created(): void
    {
        $this->actingAs($this->productManager());

        $this->post('/catalog/attributes', ['name' => 'Size'])->assertSessionHasNoErrors();
        $size = Attribute::query()->sole();

        foreach (['S', 'M', 'L'] as $value) {
            $this->post("/catalog/attributes/{$size->id}/values", ['value' => $value])->assertSessionHasNoErrors();
        }

        $this->assertSame(['S', 'M', 'L'], $size->values()->pluck('value')->all());
        $this->get("/catalog/attributes/{$size->id}/edit")->assertOk()->assertSee('Add value');
    }

    public function test_a_duplicate_value_is_refused(): void
    {
        $size = Attribute::factory()->create(['name' => 'Size']);
        AttributeValue::factory()->create(['attribute_id' => $size->id, 'value' => 'XL', 'slug' => 'xl']);

        $this->actingAs($this->productManager())
            ->post("/catalog/attributes/{$size->id}/values", ['value' => 'xl'])
            ->assertSessionHas('error');

        $this->assertSame(1, $size->values()->count());
    }

    public function test_a_value_belongs_to_its_attribute_in_the_url(): void
    {
        $size = Attribute::factory()->create();
        $colourValue = AttributeValue::factory()->create();

        $this->actingAs($this->productManager())
            ->delete("/catalog/attributes/{$size->id}/values/{$colourValue->id}")
            ->assertNotFound();
    }

    public function test_values_used_by_variants_cannot_be_deleted(): void
    {
        $value = AttributeValue::factory()->create();
        ProductVariant::factory()->create()->attributeValues()->attach($value);
        $attribute = $value->attribute;

        $this->actingAs($this->productManager());

        $this->delete("/catalog/attributes/{$attribute->id}/values/{$value->id}")->assertSessionHas('error');
        $this->delete("/catalog/attributes/{$attribute->id}")->assertSessionHas('error');

        $this->assertModelExists($value);
        $this->assertModelExists($attribute);
    }

    public function test_unused_attributes_are_deleted_with_their_values(): void
    {
        $value = AttributeValue::factory()->create();

        $this->actingAs($this->productManager())
            ->delete("/catalog/attributes/{$value->attribute_id}")
            ->assertSessionHas('success');

        $this->assertModelMissing($value);
    }
}
