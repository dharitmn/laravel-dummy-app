# Dummy Portal — Laravel 13 + NativePHP Mobile v4

A single Laravel 13 codebase that powers both a **web portal** (Blade + Livewire + Tailwind) and a **native mobile app** for Android & iOS (NativePHP Mobile v4). Models, services, repositories, validation, policies and the database are shared; only the presentation layers differ.

> **Project documentation and continuity.** This project is being transformed into an e-commerce platform in reviewed phases. Before working on it, read [`CLAUDE.md`](CLAUDE.md) and [`docs/ecommerce/README.md`](docs/ecommerce/README.md), which hold the rules, decisions, status and the exact next task.

## Stack

| Layer | Technology |
| --- | --- |
| Framework | Laravel 13, PHP 8.3 |
| Database | MySQL (SQLite in-memory for tests) |
| Web UI | Blade, Livewire 4, Tailwind CSS 4, Vite |
| Mobile | NativePHP Mobile v4 (embedded Laravel, Blade mobile views) |
| API auth | Laravel Sanctum (device tokens) |
| Web auth | Session guard + remember me + email verification |
| Authorization | spatie/laravel-permission (roles & permissions) |
| Audit trail | spatie/laravel-activitylog |
| Payments | Laravel Cashier (Stripe) — installed, key-ready |
| Queues | Database driver (Redis-ready) |

## Architecture

```
app/
├── Livewire/                  # Web + mobile Livewire components (presentation)
├── Models/User.php            # Shared User model (Sanctum, roles, activity log, UUID)
├── Modules/
│   ├── Shared/                # BaseRepository, RepositoryInterface, ApiResponses, HasUuid
│   ├── Auth/                  # Web session + Sanctum API auth, password reset, verification
│   ├── Dashboard/             # Stats service + web/API controllers
│   ├── User/                  # User CRUD, profile management
│   ├── RolePermission/        # Role CRUD + permission matrix
│   ├── Customer/              # Customer CRUD (model, repo, service, policy, requests, resources)
│   ├── Project/               # Project CRUD + assignment notifications
│   ├── Notification/          # Database notifications (web + API + mobile)
│   ├── Settings/              # Cached key/value settings store
│   └── Mobile/                # NativePHP presentation layer (routes + controllers)
└── Providers/
    ├── AppServiceProvider.php    # Rate limiters, password policy
    └── ModuleServiceProvider.php # Loads module routes, registers policies
```

Every module owns its **Models, Migrations, Controllers (Web/Api), Service, Repository, Form Requests, Policies, Routes and Resources**. Web views live in `resources/views/<module>`, mobile views in `resources/views/mobile`.

**Conventions**

- API clients (mobile) reference records by immutable **UUID**; the web uses ids internally.
- All API responses use one envelope: `{ success, message, data, meta?, errors? }` (see `ApiResponses` trait).
- All authorization goes through policies backed by `resource.action` permission names (`customers.create`, …).
- Every CRUD write, auth event and settings change is recorded via activitylog.

## Getting started

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# point DB_* at your MySQL, then:
php artisan migrate --seed
php artisan storage:link
php artisan serve        # or use Laragon vhost http://dummy.test
```

Seeded logins (password `password`): `admin@example.com` (admin), `manager@example.com` (manager). Local seeding also creates 25 demo customers with projects.

### Web addresses (since Phase 6, decision D10)

| Area | URL | Sign-in |
| --- | --- | --- |
| Customer storefront | `/` (home), `/products`, `/products/{slug}`, `/categories/{slug}`, `/cart`, `/checkout`, `/account`, `/wishlist` | shoppers at `/login` (guard `customer`) |
| Admin portal | `/admin` (`/admin/dashboard`, `/admin/products`, `/admin/orders`, `/admin/reviews`, ...) | staff at `/admin/login` (guard `web`) |
| Customer API | `/api/v1` | shopper token |
| Staff API | `/api/v1/admin` | staff token |

Old admin addresses such as `/dashboard` or `/catalog/products` redirect permanently to their `/admin` path. New Tailwind classes in Blade views need `npm run build`.

Run the queue worker for mail + notifications: `php artisan queue:work`.

### Tests

```bash
php artisan test        # main suite, SQLite in memory
composer test-mysql     # locking/concurrency suite on MySQL (database dummy_testing)
```

The main suite (406 tests on 2026-12-08) covers staff and shopper auth, token audiences, staff roles, the catalog, inventory, cart, checkout, payments through a fake gateway, orders, invoices, reports, the storefront pages, product reviews and the CRM screens. The current count is kept in `docs/ecommerce/IMPLEMENTATION_STATUS.md`. The MySQL suite needs an empty database named `dummy_testing`; it refuses to run against any database whose name does not end in `_testing`.

## API overview (Sanctum bearer token)

Staff endpoints live under **`/api/v1/admin`** and need a token with the `staff` ability. Shopper endpoints live under `/api/v1` (account, catalog, cart, wishlist, checkout, orders, payments); the ones that need login take a `shopper` token. Full specification: `docs/ecommerce/API_DOCUMENTATION.md`.

| Staff endpoint (prefix `/api/v1/admin`) | Notes |
| --- | --- |
| `POST /auth/login` | `{email, password, device_name}` → `{user, token}` (throttled) |
| `POST /auth/logout` · `GET /auth/me` · `POST /auth/forgot-password` | |
| `GET /dashboard` | stats, recent activity, upcoming deadlines |
| `apiResource /users` + `POST /profile`, `PUT /profile/password` | |
| `apiResource /roles` + `GET /permissions` | |
| `apiResource /customers` | `?search=&status=&per_page=` — UUID identifiers |
| `apiResource /projects` | `?search=&status=&priority=&customer=<uuid>&mine=1` |
| `GET/PATCH/POST/DELETE /notifications…` | list, unread-count, read, read-all, delete |
| `GET/PUT /settings` | permission-gated |

## Mobile app (NativePHP)

The mobile UI lives under `/mobile/*` with screens for login, dashboard, customers, projects, notifications, profile and settings. The app authenticates against the central API (Sanctum device token) and reads/writes all data through it, so the app and the web portal share one database — set `APP_URL` in `.env` before building (it is baked into the APK as the API base URL). Device integrations use NativePHP facades with graceful browser fallbacks:

- **Camera** → avatar capture (`Camera::getPhoto()` + `OnNative(PhotoTaken)`)
- **Geolocation** → current position on Settings
- **Biometrics** → app-lock toggle persisted in `SecureStorage`
- **Push** → `PushNotifications::enroll()`, FCM token stored on the user (`users.fcm_token`)

### Exposing the API with ngrok

The phone cannot reach `http://dummy.test`, so during development the portal is published through an ngrok tunnel and the app is built against that URL.

1. Install [ngrok](https://ngrok.com/download), sign in, then register your authtoken once:

   ```bash
   ngrok config add-authtoken <your-ngrok-authtoken>
   ```

2. Start Laragon so the portal answers at `http://dummy.test`.

3. Start the tunnel in a separate terminal and keep it running. The `--host-header` flag is required because Laragon routes requests by virtual host name:

   ```bash
   ngrok http --host-header=dummy.test 80
   ```

4. Copy the **Forwarding** https URL ngrok prints (for example `https://xxxx.ngrok-free.app`) into both `APP_URL` and `MOBILE_API_BASE_URL` in `.env`. `APP_URL` drives generated links on the web portal; `MOBILE_API_BASE_URL` is baked into the APK and is what the phone calls. They need to be separate because the NativePHP shell overrides `APP_URL` to `http://127.0.0.1` inside the app. With `APP_ENV=local` the app forces https for tunnel URLs.

5. Rebuild the app whenever `MOBILE_API_BASE_URL` changes (and clear app data after installing):

   ```bash
   php artisan native:run android
   ```

6. Free ngrok URLs rotate on every restart, which forces a rebuild each time. Reserve a static domain in the ngrok dashboard and start the tunnel with it instead:

   ```bash
   ngrok http --host-header=dummy.test --url=<name>.ngrok-free.app 80
   ```

Notes: `ApiClient` already sends the `ngrok-skip-browser-warning` header, so the free-tier interstitial does not block API calls. If the mobile login shows "Could not reach the server", the tunnel is down or the URL has rotated.

### Building the app

NativePHP Mobile requires a [license](https://nativephp.com/mobile) plus Android Studio (Android) / Xcode on macOS (iOS):

```bash
php artisan native:install       # scaffolds the android/ and ios/ shells
php artisan native:run android   # build + run on emulator/device
php artisan native:run ios       # macOS only
php artisan native:release       # bump version for store builds
```

App identity is set in `.env` (`NATIVEPHP_APP_ID`, `NATIVEPHP_APP_VERSION`, `NATIVEPHP_DEEPLINK_SCHEME`).

The app boots in WebView mode: `NATIVEPHP_BOOT_MODE=web` makes the v4 shell load `NATIVEPHP_START_URL` (`/mobile/dashboard`) directly in the WebView, so the Blade screens under `/mobile/*` remain the mobile UI. Keep it that way until screens are converted to native EDGE components: nativephp/mobile 4.5.2 cannot render a URL-based `<webview>` native element, so a `Route::native()` screen wrapping the web app shows nothing on device.

Debug builds (`native:run android`, the default) bundle `require-dev` packages too; only release builds use `composer install --no-dev`. Any dev-only package with runtime hooks, such as Telescope, must therefore be guarded so it never registers inside the native shell (see `AppServiceProvider::register()`).

After installing a rebuilt APK over an existing install, clear the app data so the new PHP bundle is extracted. The shell only re-extracts when `NATIVEPHP_APP_VERSION` or `NATIVEPHP_APP_VERSION_CODE` changes:

```bash
adb shell pm clear com.new.dummy
```

### Android Debug Build

> **Important:** your Laravel code ships inside a bundle that only `php artisan native:run android` regenerates. Run Gradle directly only to rebuild the native shell right after an artisan build — a Gradle-only build reuses the previously staged bundle, so PHP/Blade changes will not appear.

1. Navigate to the Android directory:

   ```bash
   cd nativephp/android
   ```

2. Normal debug build:

   ```bash
   gradlew.bat assembleDebug
   ```

3. The generated APK is located at:

   ```
   nativephp/android/app/build/outputs/apk/debug/app-debug.apk
   ```

4. After installing an updated APK, clear the existing app data so the updated NativePHP bundle is extracted:

   ```bash
   adb shell pm clear com.package.dummy
   ```

   Replace `com.package.dummy` with your actual Android package name if it differs — for this project it is `com.new.dummy`, taken from `NATIVEPHP_APP_ID` in `.env`.

**Troubleshooting Kotlin/Gradle daemon failures** — if the build fails with errors such as `Task :app:compileDebugKotlin FAILED` or `Daemon compilation failed`, reset the daemon and rebuild:

```bash
gradlew.bat --stop
gradlew.bat clean
gradlew.bat assembleDebug --no-daemon
```

If the issue still occurs, capture the full trace:

```bash
gradlew.bat assembleDebug --no-daemon --stacktrace
```

## Deployment (web)

1. Server: PHP 8.3+ (with `pdo_mysql`, `intl`, `gd`), MySQL 8, nginx/Apache, Node 20+ for the asset build.
2. `composer install --no-dev --optimize-autoloader`
3. `npm ci && npm run build`
4. Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, real `MAIL_*`, `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`, `SHOP_PAYMENT_GATEWAY=razorpay`; `SHOP_TIMEZONE` if the store is not on India time; `CRM_WEB_ENABLED` / `CRM_API_ENABLED` (see `docs/ecommerce/NEXT_STEPS.md` before turning either off); consider `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`.
5. `php artisan migrate --force && php artisan storage:link`
6. `php artisan config:cache route:cache view:cache event:cache` (run each)
7. Run `php artisan queue:work` under a supervisor; add `php artisan schedule:run` to cron.
8. Once, after the first Phase 5 deploy: `php artisan invoices:issue-missing` (GST invoices for orders shipped before invoices existed). Fill in the store address, GSTIN, state and invoice settings under Settings before shipping orders.
9. Serve `public/` only; HTTPS required so Sanctum/session cookies stay secure.

## Security highlights

- CSRF on all web forms; Blade escaping everywhere (no raw output of user input).
- Policies + Spatie permissions on every route and controller action.
- Login throttling (5/min per email+IP), API throttling (60/min), signed email-verification URLs.
- Password hashing (bcrypt), strong password rules in production, `current_password` check on change.
- Password reset & change revoke Sanctum tokens; deleted/deactivated users lose API access immediately.
- Avatar uploads validated (`image`, mime whitelist, 2 MB) and stored on the public disk under a hashed name.
- Soft deletes on users/customers/projects preserve referential history.
