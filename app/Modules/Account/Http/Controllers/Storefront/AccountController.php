<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Api\ChangePasswordRequest;
use App\Modules\Account\Http\Requests\Api\UpdateProfileRequest;
use App\Modules\Account\Services\ShopperAuthService;
use App\Modules\Order\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The shopper's account on the storefront (guard "customer"): overview, profile and
 * password. Same ShopperAuthService and form requests as the customer API.
 */
class AccountController extends Controller
{
    public const RECENT_ORDERS = 3;

    public function __construct(protected ShopperAuthService $auth)
    {
    }

    public function index(Request $request): View
    {
        $shopper = $request->user();

        return view('shop.account.index', [
            'shopper' => $shopper,
            'recentOrders' => Order::query()->where('shopper_account_id', $shopper->id)
                ->latest('placed_at')->latest('id')->limit(self::RECENT_ORDERS)->get(),
        ]);
    }

    public function profile(Request $request): View
    {
        return view('shop.account.profile', ['shopper' => $request->user()]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $this->auth->updateProfile($request->user(), $request->validated());

        return redirect()->route('shop.account.profile')->with('success', 'Profile updated.');
    }

    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $this->auth->changePassword($request->user(), $request->validated('password'));
        // A fresh session id; the app's tokens were signed out by the service.
        $request->session()->regenerate();

        return redirect()->route('shop.account.profile')->with('success', 'Password changed. Your app sign-ins were signed out.');
    }
}
