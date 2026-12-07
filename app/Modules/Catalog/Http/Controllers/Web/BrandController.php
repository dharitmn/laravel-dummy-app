<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreBrandRequest;
use App\Modules\Catalog\Http\Requests\UpdateBrandRequest;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Services\BrandService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BrandController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected BrandService $brands)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Brand::class);

        return view('catalog.brands.index');
    }

    public function create(): View
    {
        $this->authorize('create', Brand::class);

        return view('catalog.brands.create');
    }

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $brand = $this->brands->create($request->brandData(), $request->file('logo'));

        return redirect()->route('catalog.brands.index')->with('success', "Brand {$brand->name} created.");
    }

    public function edit(Brand $brand): View
    {
        $this->authorize('update', $brand);

        return view('catalog.brands.edit', ['brand' => $brand]);
    }

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        $this->brands->update($brand, $request->brandData(), $request->file('logo'), $request->boolean('remove_logo'));

        return redirect()->route('catalog.brands.index')->with('success', "Brand {$brand->name} updated.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        $this->authorize('delete', $brand);

        $this->brands->delete($brand);

        return redirect()->route('catalog.brands.index')->with('success', "Brand {$brand->name} deleted.");
    }
}
