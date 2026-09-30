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
| which ModuleServiceProvider loads on every request. The single native
| route below hosts those screens in a full-screen web view.
*/

Route::native('/home', Home::class);
