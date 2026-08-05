<?php

declare(strict_types=1);

namespace App\Modules\Mobile\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Services\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * The NativePHP shell embeds this same Laravel app, so the mobile UI
 * authenticates with the standard session guard — no token juggling.
 */
class MobileAuthController extends Controller
{
    public function __construct(protected AuthService $authService)
    {
    }

    public function create(): View|RedirectResponse
    {
        return auth()->check()
            ? redirect()->route('mobile.dashboard')
            : view('mobile.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        activity('auth')->causedBy($request->user())->log('mobile_login');

        return redirect()->route('mobile.dashboard');
    }

    public function destroy(): RedirectResponse
    {
        $this->authService->logoutWeb();

        return redirect()->route('mobile.login');
    }
}
