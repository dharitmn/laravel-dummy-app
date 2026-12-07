<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Marketing\Http\Requests\CouponRequest;
use App\Modules\Marketing\Models\Coupon;
use App\Modules\Marketing\Services\CouponService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    use AuthorizesRequests;

    public function __construct(protected CouponService $coupons)
    {
    }

    public function index(): View
    {
        $this->authorize('viewAny', Coupon::class);

        return view('marketing.coupons.index', [
            'coupons' => Coupon::query()->withCount('usages')->latest('id')->paginate(25),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Coupon::class);

        return view('marketing.coupons.create');
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = $this->coupons->create($request->couponData());

        return redirect()->route('coupons.index')->with('success', "Coupon {$coupon->code} created.");
    }

    public function edit(Coupon $coupon): View
    {
        $this->authorize('update', $coupon);

        return view('marketing.coupons.edit', ['coupon' => $coupon->loadCount('usages')]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->coupons->update($coupon, $request->couponData());

        return redirect()->route('coupons.index')->with('success', "Coupon {$coupon->code} updated.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        $this->coupons->delete($coupon);

        return redirect()->route('coupons.index')->with('success', "Coupon {$coupon->code} deleted.");
    }
}
