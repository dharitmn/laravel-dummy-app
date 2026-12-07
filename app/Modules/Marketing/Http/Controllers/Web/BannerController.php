<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Http\Requests\BannerRequest;
use App\Modules\Marketing\Models\Banner;
use App\Modules\Marketing\Services\BannerService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BannerController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected BannerService $banners)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Banner::class);

        return view('marketing.banners.index', [
            'banners' => Banner::query()->orderBy('position')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Banner::class);

        return view('marketing.banners.create');
    }

    public function store(BannerRequest $request): RedirectResponse
    {
        $banner = $this->banners->create($request->bannerData(), $request->uploadedImage());

        return redirect()->route('banners.index')->with('success', "Banner {$banner->title} created.");
    }

    public function edit(Banner $banner): View
    {
        $this->authorize('update', $banner);

        return view('marketing.banners.edit', ['banner' => $banner]);
    }

    public function update(BannerRequest $request, Banner $banner): RedirectResponse
    {
        $this->banners->update($banner, $request->bannerData(), $request->uploadedImage());

        return redirect()->route('banners.index')->with('success', "Banner {$banner->title} updated.");
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->authorize('delete', $banner);

        $this->banners->delete($banner);

        return redirect()->route('banners.index')->with('success', "Banner {$banner->title} deleted.");
    }
}
