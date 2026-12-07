<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreCategoryRequest;
use App\Modules\Catalog\Http\Requests\UpdateCategoryRequest;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Services\CategoryService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected CategoryService $categories)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('catalog.categories.index', ['categories' => $this->categories->tree()]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('catalog.categories.create', ['parents' => $this->categories->parentOptions()]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = $this->categories->create($request->validated());

        return redirect()->route('catalog.categories.index')->with('success', "Category {$category->name} created.");
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('catalog.categories.edit', [
            'category' => $category,
            'parents' => $this->categories->parentOptions($category),
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $this->categories->update($category, $request->validated());

        return redirect()->route('catalog.categories.index')->with('success', "Category {$category->name} updated.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $this->categories->delete($category);

        return redirect()->route('catalog.categories.index')->with('success', "Category {$category->name} deleted.");
    }
}
