<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Mobile\Support\ApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The mobile app authenticates against the central API with a Sanctum
 * device token, so the app and the web portal share one database.
 */
class MobileAuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        return session()->has('mobile.token')
            ? redirect()->route('mobile.dashboard')
            : view('mobile.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        try {
            $response = ApiClient::base()->post('auth/login', [
                'email' => $credentials['email'],
                'password' => $credentials['password'],
                'device_name' => 'mobile-app',
            ]);
        } catch (\Throwable $e) {
            report($e);

            $message = 'Could not reach the server. Check your connection (is the tunnel running?).';

            if (config('app.debug')) {
                $message .= ' ['.get_class($e).': '.$e->getMessage().']';
            }

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $message]);
        }

        if ($response->status() === 422) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => $response->json('message') ?? 'Invalid credentials.']);
        }

        if (! $response->successful()) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Server error ('.$response->status().'). Try again.']);
        }

        $token = $response->json('data.token');

        // Fetch the profile with permissions so views can gate buttons.
        $me = ApiClient::base()->withToken($token)
            ->get('auth/me', ['with_permissions' => 1])
            ->json('data.user');

        session([
            'mobile.token' => $token,
            'mobile.user' => $me,
        ]);
        session()->regenerate();

        return redirect()->route('mobile.dashboard');
    }

    public function destroy(): RedirectResponse
    {
        rescue(fn () => ApiClient::authed()->post('auth/logout'), report: false);

        session()->forget(['mobile.token', 'mobile.user']);
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('mobile.login');
    }
}
