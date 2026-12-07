<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreAttributeRequest;
use App\Modules\Catalog\Http\Requests\UpdateAttributeRequest;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Services\AttributeService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AttributeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AttributeService $attributes)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Attribute::class);

        return view('catalog.attributes.index', [
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Attribute::class);

        return view('catalog.attributes.create');
    }

    public function store(StoreAttributeRequest $request): RedirectResponse
    {
        $attribute = $this->attributes->create($request->validated());

        return redirect()->route('catalog.attributes.edit', $attribute)
            ->with('success', "Attribute {$attribute->name} created. Add its values below.");
    }

    public function edit(Attribute $attribute): View
    {
        $this->authorize('update', $attribute);

        return view('catalog.attributes.edit', ['attribute' => $attribute->load('values')]);
    }

    public function update(UpdateAttributeRequest $request, Attribute $attribute): RedirectResponse
    {
        $this->attributes->update($attribute, $request->validated());

        return redirect()->route('catalog.attributes.edit', $attribute)->with('success', "Attribute {$attribute->name} updated.");
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $this->authorize('delete', $attribute);

        $this->attributes->delete($attribute);

        return redirect()->route('catalog.attributes.index')->with('success', "Attribute {$attribute->name} deleted.");
    }
}
