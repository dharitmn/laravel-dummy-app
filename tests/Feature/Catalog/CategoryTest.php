<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Services\CategoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.2: category tree.
 */
class CategoryTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_a_category_gets_a_unique_slug_from_its_name(): void
    {
        $this->actingAs($this->productManager());

        $this->post('/catalog/categories', ['name' => 'Men Shirts', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post('/catalog/categories', ['name' => 'Men  Shirts!', 'is_active' => '1'])->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(['men-shirts', 'men-shirts-2'], Category::query()->pluck('slug')->all());
    }

    public function test_an_explicit_slug_must_be_unique_even_against_deleted_categories(): void
    {
        Category::factory()->create(['slug' => 'shoes'])->delete();

        $this->actingAs($this->productManager())
            ->post('/catalog/categories', ['name' => 'Shoes', 'slug' => 'shoes'])
            ->assertSessionHasErrors('slug');
    }

    public function test_the_tree_lists_children_under_their_parent_in_position_order(): void
    {
        $men = Category::factory()->create(['name' => 'Men', 'position' => 2]);
        $women = Category::factory()->create(['name' => 'Women', 'position' => 1]);
        Category::factory()->create(['name' => 'Shirts', 'parent_id' => $men->id, 'position' => 1]);
        Category::factory()->create(['name' => 'Dresses', 'parent_id' => $women->id]);

        $tree = app(CategoryService::class)->tree();

        $this->assertSame(['Women', 'Dresses', 'Men', 'Shirts'], $tree->pluck('name')->all());
        $this->assertSame([0, 1, 0, 1], $tree->pluck('depth')->all());

        $this->actingAs($this->productManager())->get('/catalog/categories')
            ->assertOk()->assertSeeInOrder(['Women', 'Dresses', 'Men', 'Shirts']);
    }

    public function test_a_category_cannot_move_under_itself_or_a_descendant(): void
    {
        $top = Category::factory()->create(['name' => 'Top']);
        $child = Category::factory()->create(['parent_id' => $top->id]);
        $grandchild = Category::factory()->create(['parent_id' => $child->id]);

        $this->actingAs($this->productManager());

        foreach ([$top->id, $grandchild->id] as $parentId) {
            $this->put("/catalog/categories/{$top->id}", ['name' => 'Top', 'parent_id' => $parentId])
                ->assertSessionHas('error');
        }

        $this->assertNull($top->fresh()->parent_id);

        // The edit form does not even offer them.
        $this->get("/catalog/categories/{$top->id}/edit")->assertOk()
            ->assertViewHas('parents', fn ($parents) => $parents->isEmpty());
    }

    public function test_a_category_with_subcategories_or_products_cannot_be_deleted(): void
    {
        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);
        $withProducts = Category::factory()->create();
        Product::factory()->withVariant()->create(['category_id' => $withProducts->id]);
        $empty = Category::factory()->create();

        $this->actingAs($this->productManager());

        $this->delete("/catalog/categories/{$parent->id}")->assertSessionHas('error');
        $this->delete("/catalog/categories/{$withProducts->id}")->assertSessionHas('error');
        $this->delete("/catalog/categories/{$empty->id}")->assertSessionHas('success');

        $this->assertNotSoftDeleted($parent);
        $this->assertNotSoftDeleted($withProducts);
        $this->assertSoftDeleted($empty);
    }
}
