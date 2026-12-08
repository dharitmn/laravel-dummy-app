<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Http\Controllers;

use App\Modules\MobileApp\Exceptions\ShopUnreachable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Onboarding, sign-in, registration, sign-out and password reset for the customer app.
 * Credentials go straight to the shopper API (POST /login, /register, ...); the app only
 * keeps the token the server returns, in the encrypted TokenStore.
 */
class AuthController extends Controller
{
    public function welcome(): View|RedirectResponse
    {
        return view('app.auth.welcome');
    }

    public function finishWelcome(): RedirectResponse
    {
        $this->tokens->markOnboarded();

        return redirect()->route('app.home');
    }

    public function login(): View|RedirectResponse
    {
        return $this->tokens->signedIn() ? redirect()->route('app.account') : view('app.auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $result = $this->api->post('login', [
            'email' => (string) $request->input('email'),
            'password' => (string) $request->input('password'),
            'device_name' => $this->deviceName(),
        ]);

        return $this->signedIn($request, $result->ok() ? $result->array() : null) ?? $this->refused($result);
    }

    public function register(): View|RedirectResponse
    {
        return $this->tokens->signedIn() ? redirect()->route('app.account') : view('app.auth.register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $result = $this->api->post('register', [
            'name' => (string) $request->input('name'),
            'email' => (string) $request->input('email'),
            'phone' => $request->filled('phone') ? (string) $request->input('phone') : null,
            'password' => (string) $request->input('password'),
            'password_confirmation' => (string) $request->input('password_confirmation'),
            'device_name' => $this->deviceName(),
        ]);

        return $this->signedIn($request, $result->ok() ? $result->array() : null, 'Welcome! Your account is ready.')
            ?? $this->refused($result);
    }

    public function logout(Request $request): RedirectResponse
    {
        try {
            $this->api->post('logout');
        } catch (ShopUnreachable) {
            // Offline: the token is forgotten on the phone; it expires on the server.
        }

        $this->cache->forgetPersonal();
        $this->tokens->signOut();
        $request->session()->regenerate();

        return redirect()->route('app.home')->with('success', 'You are signed out.');
    }

    public function forgotPassword(): View
    {
        return view('app.auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $result = $this->api->post('forgot-password', ['email' => (string) $request->input('email')]);

        return $result->ok()
            ? redirect()->route('app.login')->with('success', $result->message)
            : $this->refused($result);
    }

    public function resetPassword(Request $request): View
    {
        return view('app.auth.reset-password', [
            'token' => (string) $request->query('token'),
            'email' => (string) $request->query('email'),
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $result = $this->api->post('reset-password', $request->only(['token', 'email', 'password', 'password_confirmation']));

        return $result->ok()
            ? redirect()->route('app.login')->with('success', $result->message)
            : $this->refused($result);
    }

    /**
     * @param  array<string, mixed>|null  $data  {account, token} from /login or /register
     */
    private function signedIn(Request $request, ?array $data, ?string $message = null): ?RedirectResponse
    {
        if (! is_string($data['token'] ?? null) || ! is_array($data['account'] ?? null)) {
            return null;
        }

        $this->tokens->signIn($data['token'], $data['account']);
        $request->session()->regenerate();

        $intended = (string) $request->session()->pull('app.intended', '');
        $target = str_starts_with($intended, url('/app')) ? $intended : route('app.home');

        return redirect()->to($target)->with('success', $message ?? 'Signed in as '.$data['account']['name'].'.');
    }

    private function deviceName(): string
    {
        return 'Customer app ('.(getenv('NATIVEPHP_PLATFORM') ?: 'preview').')';
    }
}
