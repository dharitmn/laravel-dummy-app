<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Services;

use App\Modules\Catalog\Exceptions\CatalogRuleViolation;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Support\Slug;
use Illuminate\Support\Collection;

/**
 * Category tree. Categories are few, so the tree is built in memory from one query.
 */
class CategoryService
{
    /**
     * Every category in tree order, each with a "depth" attribute (0 for top level).
     *
     * @return Collection<int, Category>
     */
    public function tree(): Collection
    {
        $byParent = Category::query()
            ->withCount('products')
            ->orderBy('position')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Category $category) => (int) $category->parent_id);

        $ordered = collect();

        $walk = function (int $parentId, int $depth) use (&$walk, $byParent, $ordered): void {
            foreach ($byParent->get($parentId, []) as $category) {
                $category->setAttribute('depth', $depth);
                $ordered->push($category);
                $walk($category->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $ordered;
    }

    /**
     * Categories that may become the parent of $category: all except itself and its
     * descendants (which would create a cycle).
     *
     * @return Collection<int, Category>
     */
    public function parentOptions(?Category $category = null): Collection
    {
        $excluded = $category ? [$category->id, ...$this->descendantIds($category)] : [];

        return $this->tree()->reject(fn (Category $option) => in_array($option->id, $excluded, true))->values();
    }

    /**
     * @return list<int>
     */
    public function descendantIds(Category $category): array
    {
        $children = Category::query()->get(['id', 'parent_id'])->groupBy(fn ($row) => (int) $row->parent_id);
        $ids = [];
        $stack = [$category->id];

        while ($stack !== []) {
            foreach ($children->get(array_pop($stack), []) as $child) {
                $ids[] = $child->id;
                $stack[] = $child->id;
            }
        }

        return $ids;
    }

    public function create(array $data): Category
    {
        $data['slug'] = Slug::unique(Category::class, $data['slug'] ?? $data['name']);

        return Category::query()->create($data);
    }

    public function update(Category $category, array $data): Category
    {
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null && ((int) $parentId === $category->id || in_array((int) $parentId, $this->descendantIds($category), true))) {
            throw new CatalogRuleViolation('A category cannot be moved under itself or one of its subcategories.');
        }

        $data['slug'] = Slug::unique(Category::class, $data['slug'] ?? $data['name'], $category->id);

        $category->update($data);

        return $category;
    }

    /**
     * Soft delete. Refused while the category still has subcategories or products, so
     * nothing in the catalogue is left without a category.
     */
    public function delete(Category $category): void
    {
        if ($category->children()->exists()) {
            throw new CatalogRuleViolation("{$category->name} has subcategories. Move or delete them first.");
        }

        $products = $category->products()->count();

        if ($products > 0) {
            throw new CatalogRuleViolation(
                "{$category->name} has {$products} ".str('product')->plural($products).'. Move them to another category first.'
            );
        }

        $category->delete();
    }
}
