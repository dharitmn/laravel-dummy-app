<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Account\Http\Requests\Storefront\RegisterRequest;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Services\ShopperAuthService;
use App\Modules\Cart\Support\StorefrontCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Shopper sign-up, sign-in and sign-out on the storefront (guard "customer", decision D10).
 * Credentials are checked by ShopperAuthService, the same code the customer API uses.
 */
class SessionController extends Controller
{
    public function __construct(
        protected ShopperAuthService $auth,
        protected StorefrontCart $cart,
    ) {
    }

    public function create(): View
    {
        return view('shop.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $account = $this->auth->authenticate($data['email'], $data['password'], 'web_login');
        $this->signIn($request, $account, $request->boolean('remember'));

        return redirect()->intended(route('shop.account'));
    }

    public function register(): View
    {
        return view('shop.auth.register');
    }

    public function storeRegistration(RegisterRequest $request): RedirectResponse
    {
        $account = $this->auth->createAccount($request->safe()->only(['name', 'email', 'phone', 'password']));
        $this->signIn($request, $account, false);

        return redirect()->intended(route('shop.account'))->with('success', 'Welcome! Your account is ready.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();

        // Only the shopper sign-in ends; a staff session in the same browser is kept.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    protected function signIn(Request $request, ShopperAccount $account, bool $remember): void
    {
        Auth::guard('customer')->login($account, $remember);
        $request->session()->regenerate();

        // A cart started as a guest joins the account's cart.
        $this->cart->adoptGuestCart($account);
    }
}
