<?php

declare(strict_types=1);

namespace App\Modules\Account\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Modules\Account\Services\ShopperAuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

/**
 * Shopper password reset pages. The emailed link (config shop.password_reset_url, built by
 * ShopperResetPasswordNotification) opens /reset-password?token=...&email=...
 */
class PasswordResetController extends Controller
{
    public function __construct(protected ShopperAuthService $auth)
    {
    }

    public function request(): View
    {
        return view('shop.auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $this->auth->sendResetLink((string) $request->input('email'));

        // Same answer whether or not the email has an account.
        return back()->with('status', 'If an account exists for that email, we have sent a password reset link.');
    }

    public function edit(Request $request): View
    {
        return view('shop.auth.reset-password', [
            'token' => (string) $request->query('token'),
            'email' => (string) $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $this->auth->resetPassword((string) $request->input('email'), (string) $request->input('token'), (string) $request->input('password'));

        return redirect()->route('shop.login')->with('status', 'Password reset. Sign in with your new password.');
    }
}
