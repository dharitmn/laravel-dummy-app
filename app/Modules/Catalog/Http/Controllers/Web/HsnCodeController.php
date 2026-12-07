<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Http\Requests\StoreHsnCodeRequest;
use App\Modules\Catalog\Http\Requests\UpdateHsnCodeRequest;
use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Services\HsnCodeService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HsnCodeController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected HsnCodeService $hsnCodes)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', HsnCode::class);

        return view('catalog.hsn-codes.index');
    }

    public function create(): View
    {
        $this->authorize('create', HsnCode::class);

        return view('catalog.hsn-codes.create');
    }

    public function store(StoreHsnCodeRequest $request): RedirectResponse
    {
        $hsnCode = $this->hsnCodes->create($request->validated());

        return redirect()->route('catalog.hsn-codes.index')->with('success', "HSN code {$hsnCode->code} created.");
    }

    public function edit(HsnCode $hsnCode): View
    {
        $this->authorize('update', $hsnCode);

        return view('catalog.hsn-codes.edit', ['hsnCode' => $hsnCode->loadCount('products')]);
    }

    public function update(UpdateHsnCodeRequest $request, HsnCode $hsnCode): RedirectResponse
    {
        $this->hsnCodes->update($hsnCode, $request->validated());

        return redirect()->route('catalog.hsn-codes.index')->with('success', "HSN code {$hsnCode->code} updated.");
    }

    public function destroy(HsnCode $hsnCode): RedirectResponse
    {
        $this->authorize('delete', $hsnCode);

        $this->hsnCodes->delete($hsnCode);

        return redirect()->route('catalog.hsn-codes.index')->with('success', "HSN code {$hsnCode->code} deleted.");
    }
}
