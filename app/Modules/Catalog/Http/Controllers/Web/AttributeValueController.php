<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\AttributeValueRequest;
use App\Modules\Catalog\Models\Attribute;
use App\Modules\Catalog\Models\AttributeValue;
use App\Modules\Catalog\Services\AttributeService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class AttributeValueController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected AttributeService $attributes)
    {
    }

    public function store(AttributeValueRequest $request, Attribute $attribute): RedirectResponse
    {
        $value = $this->attributes->addValue($attribute, $request->validated());

        return redirect()->route('catalog.attributes.edit', $attribute)->with('success', "Value {$value->value} added.");
    }

    public function update(AttributeValueRequest $request, Attribute $attribute, AttributeValue $value): RedirectResponse
    {
        $this->attributes->updateValue($value, $request->validated());

        return redirect()->route('catalog.attributes.edit', $attribute)->with('success', "Value {$value->value} updated.");
    }

    public function destroy(Attribute $attribute, AttributeValue $value): RedirectResponse
    {
        $this->authorize('update', $attribute);

        $this->attributes->deleteValue($value);

        return redirect()->route('catalog.attributes.edit', $attribute)->with('success', "Value {$value->value} deleted.");
    }
}
