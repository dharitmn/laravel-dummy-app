# Dummy Portal — Laravel 13 + NativePHP Mobile v4

A single Laravel 13 codebase that powers both a **web portal** (Blade + Livewire + Tailwind) and a **native mobile app** for Android & iOS (NativePHP Mobile v4). Models, services, repositories, validation, policies and the database are shared; only the presentation layers differ.

## Stack

| Layer | Technology |
| --- | --- |
| Framework | Laravel 13, PHP 8.3 |
| Database | MySQL (SQLite in-memory for tests) |
| Web UI | Blade, Livewire 3, Tailwind CSS 4, Vite |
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

Run the queue worker for mail + notifications: `php artisan queue:work`.

### Tests

```bash
php artisan test
```

26 tests cover web/API auth, customer & project CRUD + policies, validation, UUID binding, notifications and the settings service.

## API overview (`/api/v1`, Sanctum bearer token)

| Endpoint | Notes |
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

The mobile UI lives under `/mobile/*` with screens for login, dashboard, customers, projects, notifications, profile and settings. The app authenticates against the central API (Sanctum device token) and reads/writes all data through it, so the app and the web portal share one database — set `MOBILE_API_BASE_URL` in `.env` before building (it is baked into the APK). Device integrations use NativePHP facades with graceful browser fallbacks:

- **Camera** → avatar capture (`Camera::getPhoto()` + `OnNative(PhotoTaken)`)
- **Geolocation** → current position on Settings
- **Biometrics** → app-lock toggle persisted in `SecureStorage`
- **Push** → `PushNotifications::enroll()`, FCM token stored on the user (`users.fcm_token`)

### Building the app

NativePHP Mobile requires a [license](https://nativephp.com/mobile) plus Android Studio (Android) / Xcode on macOS (iOS):

```bash
php artisan native:install       # scaffolds the android/ and ios/ shells
php artisan native:run android   # build + run on emulator/device
php artisan native:run ios       # macOS only
php artisan native:release       # bump version for store builds
```

App identity is set in `.env` (`NATIVEPHP_APP_ID`, `NATIVEPHP_APP_VERSION`, `NATIVEPHP_DEEPLINK_SCHEME`).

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
4. Production `.env`: `APP_ENV=production`, `APP_DEBUG=false`, real `MAIL_*`, `STRIPE_*`; consider `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`.
5. `php artisan migrate --force && php artisan storage:link`
6. `php artisan config:cache route:cache view:cache event:cache` (run each)
7. Run `php artisan queue:work` under a supervisor; add `php artisan schedule:run` to cron.
8. Serve `public/` only; HTTPS required so Sanctum/session cookies stay secure.

## Security highlights

- CSRF on all web forms; Blade escaping everywhere (no raw output of user input).
- Policies + Spatie permissions on every route and controller action.
- Login throttling (5/min per email+IP), API throttling (60/min), signed email-verification URLs.
- Password hashing (bcrypt), strong password rules in production, `current_password` check on change.
- Password reset & change revoke Sanctum tokens; deleted/deactivated users lose API access immediately.
- Avatar uploads validated (`image`, mime whitelist, 2 MB) and stored on the public disk under a hashed name.
- Soft deletes on users/customers/projects preserve referential history.
