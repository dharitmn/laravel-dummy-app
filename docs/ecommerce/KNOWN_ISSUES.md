# Known issues and limitations

Each entry: what it is, why it matters, and the planned fix or workaround. Remove an entry
only when the fix is merged, and note the removal in `CHANGELOG.md`.

## Security

**K1. API tokens never expire and carry no abilities.**
`config/sanctum.php` has `expiration => null` and tokens are created without abilities.
Once shoppers exist, a shopper token must never reach staff endpoints.
Fix: Phase 1 (abilities per audience, per-token expiry, scheduled pruning).

**K2. The mobile bundle ships the whole codebase and a cleaned copy of `.env`.**
`config/nativephp.php` `cleanup_env_keys` removes `AWS_*`, `GITHUB_*`, `DO_SPACES_*`,
`*_SECRET`, `DB_PASSWORD`, `DB_USERNAME`, but not `MAIL_PASSWORD` or `REDIS_PASSWORD`.
Admin code is also inside the app bundle.
Fix: Phase 1 extends the cleanup list; Phase 7 reviews bundle exclusions.

**K3. Every phone gets a local admin user.**
The migration `2026_08_05_100005_seed_baseline_data.php` creates `admin@example.com`
with a default password, and phones run all migrations on their own SQLite database.
The data stays on the phone, but it should not exist. Fix: Phase 1.

**K4. Trusted proxies are set to `*`.**
`bootstrap/app.php` trusts every proxy for local tunnel testing. In production this lets
clients spoof their IP. Fix: restrict to the real proxy addresses before Phase 8.

## Mobile (NativePHP 4.6.1)

**K5. Rebuilt apps keep running the old PHP code.**
The shell re-extracts the PHP bundle only when `NATIVEPHP_APP_VERSION` or
`NATIVEPHP_APP_VERSION_CODE` changes. After installing a new build with the same version,
run `adb shell pm clear <app id>` or bump the version code.

**K6. A Gradle-only build reuses a stale PHP bundle.**
`gradlew assembleDebug` repackages whatever bundle is already staged. After changing PHP
or Blade code, always build with `php artisan native:run android`.

**K7. Debug builds include `require-dev` packages.**
Any dev package that hooks into requests must not register inside the shell. Telescope
crashed the app this way (`gethostname()` is missing on Android PHP); it is now guarded in
`AppServiceProvider::register()`.

**K8. `<webview>` cannot load a URL.**
The EDGE `<webview>` element only accepts inline HTML, so native and web screens cannot
be mixed inside one screen. The app boots in WebView mode (`NATIVEPHP_BOOT_MODE=web`);
the `/home` native route is parked.

**K9. Premium plugins are not installed.**
Biometrics, push notifications, geolocation and secure storage facades exist in core but
do nothing without paid plugins (decision D5). Their calls in
`app/Livewire/Mobile/DeviceSettings.php` are wrapped in `rescue()` and silently fail.

**K10. `APP_URL` is replaced on the phone.**
The shell overrides `APP_URL` to `http://127.0.0.1`. The phone reaches the server through
`MOBILE_API_BASE_URL`, which must equal the public tunnel or server URL.

**K11. Host PHP must match `nativephp.lock`.**
`native:run` refuses to build if the host PHP minor version differs from the locked
version (currently 8.5).

## Development environment

**K12. Telescope is blocked through a tunnel.**
Telescope's `laravel/sentinel` dependency returns 401 for requests that arrive through a
trusted proxy with a public client IP. Open Telescope at the local host instead.

**K13. SQLite ignores row locks.**
Tests run on SQLite in memory, where `FOR UPDATE` has no effect. Concurrency tests for
stock protection need a MySQL test connection (Phase 1 task).

**K14. A stray line in the local `.env`.**
On the original developer machine, line 89 of `.env` was a bare value without a key and
broke every artisan command; it was commented out and needs the owner to fix or remove
it. `.env` is not in Git.

**K15. Composer 2.4 on the original machine prints PHP 8.5 deprecation notices.**
Harmless. `composer self-update` removes them.
