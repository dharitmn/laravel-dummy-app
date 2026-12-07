<?php

use App\NativeComponents\Home;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Native (NativePHP v4) routes
|--------------------------------------------------------------------------
| Loaded by nativephp/mobile itself, and only inside the native runtime,
| in tests, or under native:* commands. Keep Route::native() here.
|
| The Blade mobile screens stay in app/Modules/Mobile/routes/mobile.php,
| which ModuleServiceProvider loads on every request. The native route
| below is parked: with NATIVEPHP_BOOT_MODE=web the shell boots into the
| WebView directly, because 4.5.2 cannot render a URL-based <webview>.
*/

Route::native('/home', Home::class);
