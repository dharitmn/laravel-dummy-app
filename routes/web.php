<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    // The NativePHP shell injects NATIVEPHP_PLATFORM (android/ios) into the
    // embedded runtime — a reliable signal that we're inside the mobile app.
    if (! empty($_SERVER['NATIVEPHP_PLATFORM']) || ! empty(getenv('NATIVEPHP_PLATFORM'))) {
        return redirect()->route('mobile.dashboard');
    }

    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});
