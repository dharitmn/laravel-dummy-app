# Project improvement plan

Reviewed: 2026-09-30. This document is a recommendation only. Application code was not changed.

## 1. Summary

Dummy Portal is one Laravel 13 application that serves a web portal and a NativePHP mobile client. Shared domain code lives under `app/Modules` (models, services, repositories, policies, form requests, API and web controllers). The web UI is Blade, Livewire, and Tailwind. The mobile UI is a second Blade presentation under `/mobile/*` that does not read those models directly. It stores a Sanctum token in the session and calls the central `/api/v1` API through `App\Modules\Mobile\Support\ApiClient`.

The installed mobile framework is `nativephp/mobile` **3.3.7**, whose Composer source is the public [NativePHP/mobile-air](https://github.com/NativePHP/mobile-air) repository. Device features that exist in code (camera, biometrics, geolocation, push enrollment) use the v3 `Native\Mobile` facades and Livewire `#[OnNative]` listeners. There is no `Route::native()` screen and no `nativephp/mobile-ui` dependency. Current NativePHP mobile starters (v4) render SwiftUI and Jetpack Compose from EDGE components. That is a different UI architecture from this app.

The web and API layers are modular and already have policies, a JSON envelope, UUID identifiers, and a PHPUnit suite for auth plus customer and project APIs. The gaps that matter most are documentation that disagrees with the lockfile, mobile behavior that does not match its own labels, no automated checks for the mobile client, and no CI or release workflow in this repository.

Section 6 is the step-by-step upgrade from `nativephp/mobile` 3.3.7 to v4. It keeps the existing `/mobile` Blade screens working first, then converts them to native screens one at a time. The web portal stays on Livewire.

## 2. Findings

### Verified in this repository

**Stack actually installed**

| Claim in docs | What the repo contains |
| --- | --- |
| README title and stack table: NativePHP Mobile v4 | `composer.json` requires `nativephp/mobile: ^3.3`. `composer.lock` resolves **3.3.7** from `https://github.com/NativePHP/mobile-air.git` |
| README: Livewire 3 | `composer.lock` resolves `livewire/livewire` **v4.3.5** |
| README: Laravel Cashier is installed and key-ready | `laravel/cashier` is in `composer.json`. No PHP file references Cashier, `Billable`, or Stripe |
| README: 26 tests | 26 test methods across `tests/Feature` and `tests/Unit`. The suite was not executed for this review |

`nativephp.lock` records bundled PHP **8.3.32** with `"icu": false`. No `nativephp/mobile-camera`, `mobile-ui`, `mobile-network`, or other split plugin packages appear in `composer.lock`. Camera and the other device calls are imported from `Native\Mobile\Facades` inside the 3.3.7 package.

**Architecture that is present**

- Modules are listed explicitly in `app/Providers/ModuleServiceProvider.php` (`Auth`, `Customer`, `Dashboard`, `Mobile`, `Notification`, `Project`, `RolePermission`, `Settings`, `User`). The comment says filesystem globbing is avoided because it is unreliable in the embedded runtime.
- Web, API, and `mobile.php` route files are loaded from that list.
- `routes/web.php` sends `/` to `mobile.dashboard` when `NATIVEPHP_PLATFORM` is set, and to the web dashboard or web login otherwise.
- `config/nativephp.php` is a published NativePHP config: persistent runtime, hot reload watch paths, Android theme colors, portrait-only phone orientations, `ipad` set to `false`, and env cleanup patterns. `start_url` defaults to `/` because `.env.example` does not set `NATIVEPHP_START_URL`.
- `database/migrations/2026_08_05_100005_seed_baseline_data.php` states that the NativePHP shell runs `migrate --force` on first boot against an on-device SQLite database, and it creates `admin@example.com` with password `password` when the users table is empty. The same comment says to change that password in production. `DatabaseSeeder` creates the same admin and manager passwords, plus 25 demo customers when `APP_ENV=local`.

**Mobile data path**

- `app/Modules/Mobile/routes/mobile.php` defines login, dashboard, customer and project list/create/show, notification list and single mark-read, profile, and settings. There are no mobile update or delete routes.
- `MobileAppController` loads every screen through `ApiClient`. Customer detail issues two sequential authenticated GETs (customer, then that customer's projects). Project create loads up to 100 customers and, separately, up to 100 users.
- `ApiClient` always sends `ngrok-skip-browser-warning`. On device (`NATIVEPHP_PLATFORM` set) it uses `services.mobile_api.url`. In a browser it prefers `internal_url`. Both come from `config/services.php` (`MOBILE_API_BASE_URL`, `MOBILE_API_INTERNAL_URL`). Neither variable is in `.env.example`. The default URL is `APP_URL`.
- Login (`MobileAuthController`) catches connection failures and shows a message that mentions the ngrok tunnel. List and detail actions do not. `failLoudly()` turns HTTP 401 into a redirect to mobile login, and turns every other failed status, including 403 and 404, into HTTP 502 with the text "The server returned an error".
- `storeProject()` posts `array_filter()` of the request fields with no callback. In PHP that drops `0`, `"0"`, `null`, `false`, and empty strings, so a budget of `0` would be omitted.
- The Sanctum token and the user payload, including permission names, are stored in the session (`mobile.token`, `mobile.user`). `ApiClient::can()` reads that snapshot. Nothing in the mobile module refreshes it after login.
- `.env.example` sets `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, and `SESSION_ENCRYPT=false`. `config/session.php` uses those values. The mobile login form renders a checked "Keep me signed in" checkbox. `MobileAuthController::store()` never reads `remember`.
- `resources/views/mobile/notifications.blade.php` shows title, message, and time, and can mark one notification read. The API also exposes unread-count, read-all, and delete (`app/Modules/Notification/routes/api.php`). The notification payload includes `project_uuid` (`ProjectAssignedNotification::toArray()`), and the mobile list does not link to it. The mail action points at the web route `projects.show`.
- `users.fcm_token` is one nullable string (`database/migrations/2026_08_05_100004_add_fcm_token_to_users_table.php`). `ProfileController::updateFcmToken()` overwrites it. `ProjectAssignedNotification::via()` returns only `database` and `mail`. No application code sends an FCM or APNs message.

**Device integration that is present, and what it does not do**

- `app/Livewire/Mobile/ProfileForm.php` calls `Camera::getPhoto()` and uploads the file from `PhotoTaken` to `POST /api/v1/profile`.
- `app/Livewire/Mobile/DeviceSettings.php` calls `Biometrics::prompt()`, stores `biometric_lock` in `SecureStorage`, calls `PushNotifications::enroll()`, posts the token to `profile/fcm-token`, and calls `Geolocation::getCurrentPosition()`. Each call is wrapped in `rescue()`. The settings view says biometric lock will "Require Face ID / fingerprint to open the app". The only reads and writes of `biometric_lock` are in `DeviceSettings`. Login, `/`, and the mobile middleware do not consult it.
- Location is shown on the settings screen and is not written to a customer, project, or user field.
- `config/nativephp.php` `permissions` and `permission_localizations` are commented examples. The app does not set `NSCameraUsageDescription` or a location usage string.
- `.env.example` sets `NATIVEPHP_DEEPLINK_SCHEME=dummyapp` and `NATIVEPHP_APP_ID=com.itcc.dummy`. No application route or controller references that scheme. README troubleshooting tells the reader to clear package `com.new.dummy` and also mentions `com.package.dummy`.
- `resources/views/components/mobile-layout.blade.php` sets `maximum-scale=1, user-scalable=no`, uses safe-area insets, and renders a five-tab bar with visible text labels. The notifications icon link has `aria-label="Notifications"`. Customer and project search fields use a placeholder and no `<label>`. The appearance control is `<x-button ... onclick="toggleDarkMode()">`.
- Customer and project list screens have empty states and previous/next pagination. Create forms use labels. Detail screens are read-only. Profile can save name, email, and phone. `PUT /api/v1/profile/password` exists and is not called from the mobile profile screen. The mobile login screen has no forgot-password link. The web auth routes do.

**Tests, tooling, and release**

- Tests that exist: `tests/Feature/Auth/ApiAuthTest.php`, `tests/Feature/Auth/WebAuthTest.php`, `tests/Feature/CustomerApiTest.php`, `tests/Feature/ProjectApiTest.php`, `tests/Unit/SettingsServiceTest.php`, plus placeholder `tests/Feature/ExampleTest.php` and `tests/Unit/ExampleTest.php` (`test_that_true_is_true`).
- No test file references `Mobile`, `ApiClient`, or `/mobile`.
- `laravel/pint` is a dev dependency. There is no `pint.json` and no PHPStan or Pest config.
- There is no `.github/` directory. `composer.json` name is still `laravel/laravel`.
- `CHANGELOG.md` compare URLs point at `https://github.com/your-org/dummy`.
- `.gitignore` ignores `.env` and `/vendor`. It does not mention `nativephp/`. No `nativephp/android` or `nativephp/ios` tree was present in this checkout.
- `config/nativephp.php` `cleanup_env_keys` includes `*_SECRET`, `DB_PASSWORD`, and `DB_USERNAME`. It does not list `STRIPE_KEY` or `MAIL_PASSWORD`. `APP_KEY` is also not listed (the embedded app needs an app key to run).

### Assumptions and comparisons (not defects by themselves)

- NativePHP's current public docs describe SuperNative as the v4 default: `Route::native()`, EDGE Blade components, and platform widgets, with the web view still available. That description was read from the public docs and from [mobile-starter](https://github.com/NativePHP/mobile-starter) `routes/mobile.php`, which is only `Route::native('/', Home::class)`. This app's Blade screens can keep working on a web view after a framework upgrade. Moving them to EDGE is a UI rewrite, not a version bump.
- [mobile-starter](https://github.com/NativePHP/mobile-starter) `composer.json` requires `nativephp/mobile: ^4.5`, `nativephp/mobile-ui: ^0.3`, and `nativephp/mobile-browser: ^1.0`, plus a Composer repository at `https://plugins.nativephp.com`. This app does not use that repository. Whether 3.3.7 can be upgraded in place without a NativePHP license or that plugin repository was not tested here.
- The project README says a NativePHP license is required to build. The mobile-air README describes the framework as MIT. Both statements were read from those files. This review did not run `php artisan native:install` or confirm how licensing is enforced.
- The on-device database is SQLite because the baseline migration comment says so. This checkout has no built Android or iOS project, so the shell's actual `DB_CONNECTION` was not inspected. `.env.example` still points the app at MySQL.
- `nativephp.lock` `"icu": false` was not checked against the bundled PHP binary. No application code path was found that requires `intl`.
- Touch-target sizes, VoiceOver, and TalkBack were not measured on a device.
- Plugin READMEs for camera and network describe v4-style packages and `Native::test()` helpers. Those helpers are not available as installed dependencies in this lockfile. Recommending them is a later-upgrade option.

### NativePHP material that was read

Public GitHub API and raw files, fetched 2026-09-30. Repositories were not cloned.

- Organization listing: 41 public repositories. The relevant ones are linked in section 8.
- `mobile-air`: framework README (embedded PHP, plugins, on-device queues, push, hot reload).
- `mobile-starter`: `composer.json`, `README.md`, `routes/mobile.php`, `.github/workflows/tests.yml`. The starter runs PHPUnit on Ubuntu with PHP 8.4, and its README describes a daily dependency-update workflow plus an iOS simulator build workflow.
- `mobile-ui`: README documents EDGE theming, `a11y-label` / `a11y-hint`, list `on-end-reached`, date pickers, and component tests. The top of that README is a short generated plugin stub (`NativeUI::execute`); the component documentation below it is the useful part.
- `super-native`: `routes/mobile.php` uses `Route::native()` and `Route::nativeGroup()` for tab layouts. One plain `Route::get` remains for an embedded web view demo.
- `kitchen-sink-mobile`: default branch reported by the API is `2.x`. Its `composer.json` requires Laravel 12, Livewire Flux, and `nativephp/mobile: *`. Treat it as the older web-view demo, not the v4 UI reference.
- `mobile-camera` and `mobile-network`: READMEs for photo capture, gallery picker, connectivity status (`connected`, `type`, `isExpensive`), and test fakes. This app's camera usage matches the older in-core `Camera::getPhoto()` + `PhotoTaken` shape. It does not call a network status API.

## 3. Mobile app recommendations

### Usability

- Make the biometric control match its behavior. Either prompt when the app opens and when it returns to the foreground while `biometric_lock` is `1`, or change the settings copy so it describes a one-time prompt. The current label promises an app lock. `EnsureMobileAuthenticated` only checks that `mobile.token` is non-empty.
- Remove the "Keep me signed in" checkbox or implement it. As written it is checked by default and ignored. Session lifetime in `.env.example` is 120 minutes.
- Map API failures to specific screens: connection failure, 401 (already redirected), 403, 404, and 422. A 403 today becomes a 502 page, which looks like an outage.
- On the notification row, link `project_uuid` to `mobile.projects.show` when it is present. The payload already contains it.
- Add the mobile actions that the API already supports and the web app already has, if field use needs them: customer and project update, password change (`PUT /api/v1/profile/password`), and forgot-password. Do not add them until the product owner confirms the mobile scope. The absence is a parity gap, not a broken route.
- Stop filtering project create with bare `array_filter()` so a zero budget is submitted.
- Replace full-page previous/next with a pattern that keeps the query string and the scroll position. Pagination already preserves the query via `fullUrlWithQuery`. The missing piece is not losing context on a slow round trip. If the UI later moves to `nativephp/mobile-ui`, that package's `native:list` `on-end-reached` is the equivalent.

### Performance

- Keep the persistent runtime (`config/nativephp.php` `runtime.mode` is already `persistent`). The slow part visible in code is the extra network hop: every screen waits on `MOBILE_API_BASE_URL` with a 25 second timeout and a 10 second connect timeout, and customer detail plus project create each fire two requests in series.
- Add a small read model for the pickers (customers and assignees) instead of `per_page=100` on every visit to project create, once list sizes are known. One hundred rows is a hard cap in `MobileAppController::createProject()`, so assignees beyond that page cannot be selected. That is a functional limit as well as a performance one.
- Cache the last successful dashboard and list payloads in the local store with a visible "updated at" time, and render them when the next request fails. There is no cache of API payloads today.

### Offline behavior

- The mobile UI has no offline path. A tunnel or API outage fails login with a message and fails other screens through an uncaught HTTP exception or a 502.
- After a framework decision, use the network plugin's status (`connected`, `type`, `isExpensive`) to block submits and to explain why a list is stale. That package is not installed. On 3.3.7, confirm whether an equivalent facade already exists in the monolith before adding a v4 plugin.
- Do not move customer and project records back into on-device SQLite unless the product owner wants offline writes. The 1.1.0 changelog intentionally made the phone a client of one API so the web portal and the app share one database. Offline caches should be read-through copies with a conflict rule, not a second source of truth.

### Accessibility

- Remove `user-scalable=no` and `maximum-scale=1` from `resources/views/components/mobile-layout.blade.php` so pinch zoom works.
- Give the customer and project search inputs a visible or screen-reader label. Placeholders are the only name those fields have.
- Give the appearance button an accessible name that includes the current theme, and update it after toggle.
- Keep text on the tab bar. It already supplies a name for each tab. Icon-only controls, if added later, need an accessible name. `mobile-ui` documents `a11y-label` and `a11y-hint` for EDGE components; those attributes apply only after a SuperNative migration.
- Before an App Store build, set real iOS usage strings in `config/nativephp.php` `permissions` for camera, Face ID, location, and photo library, matching the features the screens actually call. The keys are present only as comments.

### Security

- The API token lives in the Laravel session. With `SESSION_ENCRYPT=false` and the database session driver, that token is stored in the session table in clear text. Store the token in `SecureStorage` (already used for the biometric flag) and keep only a non-secret marker in the session.
- Treat UI permission checks as hints. The API policies remain the authority, which is already how the controllers are written. Refresh the cached permission list on resume so revoked access disappears from the tab bar without waiting for a 403.
- The baseline migration ships `admin@example.com` / `password` inside the app bundle and runs it on the device database when the users table is empty. Web routes, including `/login`, are in the same bundle. Confirm that a person who opens `/login` inside the shell cannot use that account, and do not run that migration against a production MySQL database that has an empty users table.
- `fcm_token` is hidden from serialization on `User`, which is appropriate. Enrollment still displays the first 12 characters of the token on the settings screen. One column means the latest device replaces any previous device for that user.
- Review `cleanup_env_keys` before a store build if production `.env` values are present at bundle time. `STRIPE_SECRET` matches `*_SECRET`. `STRIPE_KEY` and `MAIL_PASSWORD` do not.
- Drop the ngrok header from device requests, or gate it on a local environment flag, so production traffic is not tied to a development tunnel.

### Platform integration

- Push enrollment is only half of the feature. The token is stored and no notification class sends it. Assignment email links to the web project page, not `dummyapp://` or `/mobile/projects/{uuid}`.
- Geolocation and the biometric toggle are demonstration controls unless product wants them in a workflow. Location is not attached to a record.
- `NATIVEPHP_DEEPLINK_SCHEME` is configured and unused. Use it for notification and email links if the app should open a project directly.
- README Android steps require `php artisan native:run android` before `gradlew assembleDebug`, then `adb shell pm clear` so the extracted bundle updates. Keep that order. A Gradle-only rebuild is documented as stale. Align the package name in that section with `NATIVEPHP_APP_ID` (`com.itcc.dummy` in `.env.example`).
- Portrait-only and `ipad => false` are explicit. Leave them until there is a layout for landscape and iPad.

## 4. Whole-project recommendations

### Architecture

- Keep one domain layer and two presentation layers. The module layout already does this. Do not duplicate customer and project rules inside `MobileAppController`; keep validation and authorization on the API (form requests and policies) and make the mobile controllers a thin client.
- Fix the version story before any large UI migration. The code is a v3 web-view client (`/mobile` Blade plus Livewire). v4 SuperNative (`Route::native` plus `nativephp/mobile-ui`) is the current starter and demo style. Choose one target and document it. A reasonable sequence is: stay on the web view, correct the client bugs, add HTTP-level tests, then upgrade the package only when a license and the plugin repository are available. Convert screens to EDGE one at a time. `super-native` still shows a plain web route used inside a web view, so a mixed app is a supported shape.
- Decide what to do with Cashier. It is an unused dependency. Remove it until billing is in scope, or attach `Billable` and webhook routes when the product owner wants payments.
- The single `fcm_token` column cannot represent two phones. If push is in scope, store tokens per device with revocation on logout.

### Maintainability

- Correct README, CHANGELOG links, and `.env.example` so a new checkout lists `MOBILE_API_BASE_URL`, `MOBILE_API_INTERNAL_URL`, `NATIVEPHP_START_URL=/`, and the real package id. State Livewire 4 and `nativephp/mobile` 3.3.7 until the upgrade happens.
- Replace the placeholder unit test. Point `composer.json` `name` at this project when the repository owner is known.
- Add `nativephp/` build output to `.gitignore` if those trees are generated locally and should not be committed. Confirm that choice before ignoring them; this checkout does not contain them.
- Keep the explicit module list. The glob workaround is documented from a real Android boot failure in CHANGELOG 1.1.0.

### Testing

- Add feature tests that fake `Http::` and hit `/mobile/login`, dashboard, customer create, and the 401 redirect. That covers `ApiClient`, `failLoudly()`, and the ignored remember field without an emulator.
- Add a test that a zero budget is still posted, once that filter is fixed.
- Add a test that the mobile notification list includes the project link when `project_uuid` is present.
- Cover roles, user management, and notification API routes. They have controllers and no feature tests.
- Run `vendor/bin/pint --test` in CI. Pint is already required.
- Device tests (`Native::test()`, camera and network fakes) belong after the framework version that provides them. They are described in the camera and network plugin READMEs and are not in this lockfile.

### CI/CD

- Add a workflow modeled on `mobile-starter`'s `tests.yml`: checkout, PHP 8.3 (this app's constraint; the starter uses 8.4 because it is on mobile 4.x), `composer install`, copy `.env.example`, `php artisan key:generate`, `php artisan test`.
- Run Pint in the same workflow.
- Do not add a store upload workflow until signing secrets and a license are available. The starter's iOS simulator workflow is a useful pattern later, and it requires macOS runners. Android debug builds are documented as a local Gradle flow.
- `config/nativephp.php` already has an App Store Connect API block driven by env vars. Leave those empty in git.

### Documentation

- One page should state: web and API share MySQL; the phone bundle's SQLite holds sessions and cache; business data comes from `MOBILE_API_BASE_URL`, which is fixed at build time.
- Document the two preview modes: browser previews must set `MOBILE_API_INTERNAL_URL` so `/mobile` does not call itself through ngrok; device builds must set a reachable `MOBILE_API_BASE_URL`.
- Record the Gradle-versus-artisan bundle rule that is already in the README, with one package id.

### Release process

- `NATIVEPHP_APP_VERSION` and `NATIVEPHP_APP_VERSION_CODE` are the store versions (`1.0.0` and `1` in `.env.example`). `version_code` must increase for every Play upload. Tie that bump to the changelog entry.
- CHANGELOG 1.1.0 is the last noted release and its compare URLs are placeholders. Point them at the real remote before tagging.
- Production web steps in the README (config cache, queue worker, HTTPS) are separate from the mobile bundle. A web deploy does not update installed apps. Say that in the release notes so operators do not expect an APK to pick up PHP changes without `native:run` or a store build.
- Strip demo credentials before any store or production artifact. The migration and seeder both embed `password`.

## 5. Prioritized implementation sequence

Each step is independently shippable. Later steps depend only where noted.

### 1. Make the docs and example env match the code

- Benefit: install and device builds stop following the wrong major version, package id, and API URL.
- Dependencies: none.
- Acceptance criteria: README states `nativephp/mobile` 3.3.7 and Livewire 4.3.x; `.env.example` documents `MOBILE_API_BASE_URL`, `MOBILE_API_INTERNAL_URL`, and `NATIVEPHP_START_URL`; the Android section uses `com.itcc.dummy` or clearly says the id comes from `NATIVEPHP_APP_ID`; CHANGELOG links are either real or marked as unset. No application behavior change.

### 2. Correct mobile client error handling and the project-create payload

- Benefit: outages, denied permissions, and a zero budget no longer look like a generic server failure or a dropped field.
- Dependencies: step 1 only for the env names used in messages.
- Acceptance criteria: HTTP connection failures on dashboard, lists, and forms render an error state and keep the user on the mobile shell; 401 still returns to login and clears `mobile.token`; 403 and 404 do not use status 502; `storeProject` submits budget `0`; feature tests with `Http::fake()` cover login success, login unreachable, 401, and 422.

### 3. Align session, remember-me, and token storage

- Benefit: the sign-in screen tells the truth, and the bearer token is not sitting in an unencrypted session row.
- Dependencies: step 2's login tests.
- Acceptance criteria: the remember checkbox is removed or it changes session lifetime in a tested way; the token used by `ApiClient::authed()` is read from `SecureStorage` on device, with a defined browser-preview fallback; logout clears it; existing 401 handling still redirects to login.

### 4. Make biometric lock real or rename it

- Benefit: the setting no longer claims an app lock it does not enforce.
- Dependencies: product-owner choice in section 7. Implementation can start with a copy change if the choice is delayed.
- Acceptance criteria: if the choice is a real lock, a cold start and a return to the app with the flag set call `Biometrics::prompt()` before showing dashboard data, and failure stays on a locked screen; if the choice is a demo, the settings sentence no longer says the app requires Face ID or fingerprint to open. A test covers the flag check that does not need a device (the gate's decision given a faked flag).

### 5. Add CI for the existing suite and Pint

- Benefit: the 26 current tests, plus the new mobile HTTP tests, run on every push.
- Dependencies: steps 2 and 3 so the new tests are in the suite. Pint may need a one-time format commit; do that only when asked.
- Acceptance criteria: a GitHub Actions workflow on push and pull request runs `php artisan test` on PHP 8.3 and exits non-zero on failure. A second step runs Pint in test mode. Secrets are not required.

### 6. Notification and push honesty

- Benefit: an assignment the user already stores can be opened on the phone; push is either sent or described as enrollment-only.
- Dependencies: product-owner choice on whether a server should send FCM. The in-app link does not need that choice.
- Acceptance criteria: a notification whose payload has `project_uuid` links to the mobile project screen; mail or push copy is updated only if the owner wants a deep link; if push sending is declined, the settings screen says enrollment stores a token and the server does not send pushes yet. Logout clears or replaces `fcm_token` for that device if sending is implemented.

### 7. Offline read cache and connectivity messaging

- Benefit: the last dashboard and lists remain visible when the API is unreachable.
- Dependencies: step 2's error states. Network plugin only if the owner approves a v4 upgrade; otherwise detect failure from the HTTP client the app already has.
- Acceptance criteria: a failed refetch shows the last successful payload and a timestamp; submit buttons stay disabled while offline; the cache is dropped on logout; a test fakes a failure after a successful response and asserts the cached list is shown.

### 8. Accessibility and iOS permission strings

- Benefit: zoom works, search fields have names, and a future iOS build has usage strings that match the camera, biometrics, and location calls.
- Dependencies: none for the Blade changes. Store submission depends on Apple review, which is outside this repo.
- Acceptance criteria: the viewport meta allows scaling; search fields have labels; the theme button exposes state; `config/nativephp.php` `permissions` contains non-placeholder strings for the device features the Livewire components call.

### 9. Upgrade `nativephp/mobile` using section 6

- Benefit: the phone bundle matches the current NativePHP release, with the existing Blade client still loading, and a defined path onto native screens.
- Dependencies: steps 1–5. PHP 8.4. A NativePHP license for the premium plugins this app already calls (biometrics, geolocation, secure storage, Firebase push). Section 6 is the procedure.
- Acceptance criteria: `composer.lock` resolves `nativephp/mobile` 4.x; `php artisan test` passes; `/mobile/login` still renders in the browser and inside the upgraded shell; the web dashboard still renders through Livewire; one native screen exists only after phase G.

### 10. Release hygiene

- Benefit: a store build does not ship demo admin credentials or an unchanged `version_code`.
- Dependencies: step 9 if the upgrade changes the native shell; otherwise it can follow step 5.
- Acceptance criteria: production bundle instructions say how `version_code` increments; the baseline migration does not create a known password in production; `cleanup_env_keys` covers every secret that a production `.env` might contain at bundle time; changelog compare URLs resolve.

## 6. Step-by-step upgrade (nativephp/mobile 3.3.7 to v4)

Do the phases in order. Phase A through F keep the current Blade mobile UI inside a v4 web view. Phase G converts screens to native EDGE components. Stop after phase F if the product owner wants the web view to remain the mobile UI.

Sources for the commands: the [v4 upgrade guide](https://nativephp.com/docs/mobile/4/getting-started/upgrade-guide), the [SuperNative web-view opt-out](https://nativephp.com/docs/mobile/4/architecture/super-native), [mobile-starter `composer.json`](https://github.com/NativePHP/mobile-starter/blob/main/composer.json) (`nativephp/mobile` ^4.5, `nativephp/mobile-ui`, `nativephp/mobile-browser`), and the plugin pages linked below. This checkout was not upgraded while writing these steps.

### What this repository changes, and what it keeps

| Today (verified) | After the package upgrade | After screen conversion |
| --- | --- | --- |
| `composer.json` PHP `^8.3`, `nativephp/mobile` `^3.3` locked at 3.3.7 | PHP `^8.4`, `nativephp/mobile` `^4.5` | Same |
| Camera, biometrics, geolocation, push, secure storage, and `System` come from the 3.3.7 monolith | `System` stays in core. The others become plugins (table in phase C) | Same plugins |
| Mobile screens are Blade routes in `app/Modules/Mobile/routes/mobile.php` | Those routes stay. A native route hosts a full-screen web view | Each converted screen becomes `Route::native()` |
| Web portal uses Livewire (`app/Livewire/CustomersTable.php` and the other tables) | Livewire stays. The web portal is a separate UI | Livewire stays |

`composer.lock` does not contain `nativephp/mobile-device`, `mobile-dialog`, `mobile-file`, or `mobile-system`. The upgrade guide's `php artisan native:plugin:uninstall --core-v4` step applies only when those four packages are installed. Skip it on this repository.

There is no `app/Providers/NativeServiceProvider.php`, no `google-services.json`, and no `GoogleService-Info.plist`.

### Phase A — Freeze a known-good tree

1. Commit or stash the current work, then create an upgrade branch.
2. Record `composer.lock`'s `nativephp/mobile` version (3.3.7) and `nativephp.lock` (PHP 8.3.32).
3. Run `php artisan test` and save the output. The suite had 26 tests at review time and had not been executed for that review. Fix failures before changing NativePHP.
4. Copy `.env` to a private backup. The bundle step reads it.

Stop if the test suite is already red. An upgrade on a failing suite hides regressions.

### Phase B — Move the CLI to PHP 8.4

The upgrade guide states that v3 used PHP 8.3 and `nativephp/mobile` v4 requires PHP 8.4 or newer. Composer will refuse the update on 8.3.

1. Install PHP 8.4 and select it for this project (Laragon: Menu → PHP → 8.4, then open a new shell).
2. Confirm `php -v` prints 8.4.x.
3. In `composer.json`, change `"php": "^8.3"` to `"php": "^8.4"`. Laravel 13 in this project already allows 8.3 and above (`^8.3`), so 8.4 stays inside the framework constraint. The explicit floor has to move because the mobile package will require 8.4.

Stop if `php -v` is still 8.3. Do not run `composer update` yet.

### Phase C — Add the plugins that replace the v3 facades

v4 core includes `Device`, `Dialog`, `File`, and `System`. Installing `nativephp/mobile-system` conflicts with core. This app calls `System` from `app/Livewire/Mobile/DeviceSettings.php`. Leave that import on `Native\Mobile\Facades\System` and do not add the system plugin.

These calls are in the Livewire mobile classes and are not separate Composer packages today:

| Call site | Facade | v4 package | Cost (from the plugin pages, 2026-09-30) |
| --- | --- | --- | --- |
| `ProfileForm` | `Camera` | `nativephp/mobile-camera` | Free |
| `DeviceSettings` | `Biometrics` | `nativephp/mobile-biometrics` | Premium |
| `DeviceSettings` | `Geolocation` | `nativephp/mobile-geolocation` | Premium |
| `DeviceSettings` | `PushNotifications` | `nativephp/mobile-firebase` | Premium |
| `DeviceSettings` | `SecureStorage` | `nativephp/mobile-secure-storage` | Premium |
| `DeviceSettings` | `System` | Built into `nativephp/mobile` v4 | Included |

Premium packages are served from `https://plugins.nativephp.com`. The plugin pages show this one-time Composer setup, using the email and license key from the NativePHP account:

```bash
composer config repositories.nativephp-plugins composer https://plugins.nativephp.com
composer config http-basic.plugins.nativephp.com you@example.com your-license-key
```

`composer config` writes `auth.json`. That file is already listed in `.gitignore`. Do not commit the license key.

Geolocation constraint while the UI is still a web view: the [geolocation plugin page](https://nativephp.com/plugins/nativephp/mobile-geolocation) says 2.x requires the v4 native-UI runtime and tells web-view apps to stay on 1.x. Pin `nativephp/mobile-geolocation` to `^1.0` through phase F. Move to 2.x only in phase G, when the settings screen is a native component.

Camera can be required in this phase. Register every plugin only after `nativephp/mobile` 4.x is installed (phase D), because `native:plugin:register` comes from that package.

Firebase files, from the [mobile-firebase plugin page](https://nativephp.com/plugins/nativephp/mobile-firebase): place `google-services.json` (Android) and `GoogleService-Info.plist` (iOS) in the project root before a device build that enrolls push. Those files are absent today. Push enrollment will not succeed until they exist. Add both filenames to `.gitignore` if they contain project secrets, and document the expected path in the README.

### Phase D — Bump the framework and keep the Blade UI

1. Set the constraint to the range the current starter uses. On 2026-09-30, [mobile-starter](https://github.com/NativePHP/mobile-starter/blob/main/composer.json) required `nativephp/mobile: ^4.5`. The upgrade guide's sample shows `~4.0.0`; prefer `^4.5` so the `APP_ENV=production` store rule below is in force. Re-read the starter constraint on the day of the upgrade and match it.

   ```json
   "nativephp/mobile": "^4.5"
   ```

2. Require the plugins from phase C in the same update:

   ```bash
   composer require nativephp/mobile:^4.5 nativephp/mobile-camera nativephp/mobile-biometrics nativephp/mobile-geolocation:^1.0 nativephp/mobile-firebase nativephp/mobile-secure-storage
   ```

3. If Composer reports a conflict with `nativephp/mobile-system` or the other three absorbed plugins, remove that package. This lockfile does not contain them, so a conflict means one was added later.
4. Publish the plugin provider once, then register each plugin. The [using plugins](https://nativephp.com/docs/mobile/4/plugins/using-plugins) guide says Composer install alone does not compile the native code:

   ```bash
   php artisan vendor:publish --tag=nativephp-plugins-provider
   php artisan native:plugin:register nativephp/mobile-camera
   php artisan native:plugin:register nativephp/mobile-biometrics
   php artisan native:plugin:register nativephp/mobile-geolocation
   php artisan native:plugin:register nativephp/mobile-firebase
   php artisan native:plugin:register nativephp/mobile-secure-storage
   php artisan native:plugin:list
   ```

5. Rebuild the native shells:

   ```bash
   php artisan native:install --force
   ```

   `--force` rewrites the Android and iOS projects for v4. `nativephp.lock` should then show a PHP 8.4 bundle. Confirm the application id is still `NATIVEPHP_APP_ID` (`com.itcc.dummy` in `.env.example`).

6. Keep the current screens on the web view. The v4 docs say the web view is a component inside one native route, and `NATIVEPHP_START_URL` should point at that route:

   - Add a native screen whose Blade contains a full-screen web view aimed at `/` (the docs use `<webview php url="/" fullscreen />` on a `Route::native()` component).
   - Set `NATIVEPHP_START_URL` to that native route, for example `/home`.
   - Leave `routes/web.php` as it is. Inside the shell, `/` already redirects to `mobile.dashboard` when `NATIVEPHP_PLATFORM` is set.

7. Route-file hazard, specific to this repo. `ModuleServiceProvider` loads `app/Modules/Mobile/routes/mobile.php` on every request, including the web portal. v4 also auto-loads a root `routes/mobile.php`, and only in the native app. Put `Route::native()` routes in the root `routes/mobile.php` that the package loads. Leave the existing Blade routes in `app/Modules/Mobile/routes/mobile.php`. Registering `Route::native()` from the module file would run that macro during a normal `php artisan serve` of the web portal.

8. Vite. The upgrade guide says `native:run` and `native:watch` no longer start Vite unless `--vite` is passed. This app's mobile layout loads Tailwind through Vite (`resources/views/components/mobile-layout.blade.php`). Before a device build, run `npm run build`, or start the dev loop with `php artisan native:run --watch --vite`.

9. `#[OnNative(...)]` on `ProfileForm` and `DeviceSettings` stays while those classes remain Livewire components. The web-view-to-native skill changes that attribute to `#[On]` only when the class extends `NativeComponent`.

Acceptance for this phase: `composer show nativephp/mobile` prints 4.5 or newer; `php artisan test` still passes; `php artisan serve` still opens the web login and the web dashboard; `/mobile/login` still renders in the browser.

### Phase E — Prove the web portal and the API client

The bundled v3-to-v4 skill removes Livewire at the end of a full native rewrite. Do not do that here. These web classes are Livewire and serve the portal, not the phone shell:

- `app/Livewire/CustomersTable.php`
- `app/Livewire/ProjectsTable.php`
- `app/Livewire/UsersTable.php`
- `app/Livewire/NotificationBell.php`

Run:

```bash
php artisan test
npm run build
```

Click through web login, the dashboard, a customer list, and a project list. Then open `/mobile/login` in the browser with `MOBILE_API_INTERNAL_URL` set, sign in, and open the dashboard. That exercises `ApiClient` without a device.

### Phase F — Rebuild and install the Android shell

Follow the order already in the README. `php artisan native:run android` regenerates the PHP bundle. A later `gradlew assembleDebug` alone reuses the previous bundle.

From 4.5, the upgrade guide says a public store build must be packaged with `APP_ENV=production`. Any other `APP_ENV` is a testing build (Play internal/closed testing, TestFlight internal testers). Use `APP_ENV=local` for this debug install. Switch to production only for the store artifact in phase H.

1. Set `MOBILE_API_BASE_URL` to a host the phone can reach. It is compiled into the app.
2. Ask which platform, then run `php artisan native:run android` (or `ios` on macOS).
3. After install, clear the old app data so the new bundle is extracted:

   ```bash
   adb shell pm clear com.itcc.dummy
   ```

   Use the value of `NATIVEPHP_APP_ID` if it differs.

4. On the device: sign in, open customers, open a project, take an avatar photo, and enroll push if the Firebase files from phase C are present. Biometrics, location, and secure storage need the premium plugins registered in phase D.

iOS minimum: the biometrics plugin page and the mobile-ui upgrade notes both cite iOS 18.2. Confirm the deployment target after `native:install --force` before an iOS build. Android min SDK is already described in `config/nativephp.php`.

Stop if the web view is blank. Check that `npm run build` ran, `NATIVEPHP_START_URL` points at the native web-view route, and that route's web view URL is `/`.

### Phase G — Convert screens to native UI, one at a time

Start this phase only after phase F is signed in on a device. Reference implementations: [mobile-starter `routes/mobile.php`](https://github.com/NativePHP/mobile-starter/blob/main/routes/mobile.php) (`Route::native('/', Home::class)`) and [super-native `routes/mobile.php`](https://github.com/NativePHP/super-native/blob/main/routes/mobile.php) (`Route::nativeGroup` for tabs).

1. Require the UI package the starter uses, and register it:

   ```bash
   composer require nativephp/mobile-ui
   php artisan native:plugin:register nativephp/mobile-ui
   ```

   The mobile-ui package supplies the EDGE elements. Without it, native screens have no button, list, or text components.

2. Suggested order, matching the routes that exist today:

   | Order | Current route | Why this order |
   | --- | --- | --- |
   | 1 | `mobile.login` | Small form, no device API |
   | 2 | `mobile.dashboard` | One API call, no writes |
   | 3 | `mobile.customers` and `mobile.customers.show` | List and detail |
   | 4 | `mobile.projects` and `mobile.projects.show` | List, filters, detail |
   | 5 | `mobile.notifications` | List plus one write |
   | 6 | `mobile.customers.create` and `mobile.projects.create` | Forms and the `array_filter` budget bug |
   | 7 | `mobile.profile` | Camera plugin |
   | 8 | `mobile.settings` | Biometrics, geolocation, push, secure storage |

3. For each screen: `php artisan native:make ScreenName`, move the data loading from `MobileAppController` into that component (still through `ApiClient`), register `Route::native()` in the root `routes/mobile.php`, and point the tab or link at the new URI. Leave the old Blade route in place until the native screen is verified, then remove that one Blade route.
4. Shared tab bar: after login, dashboard, customers, and projects exist as native screens, replace the five-link HTML bar in `resources/views/components/mobile-layout.blade.php` with one `Route::nativeGroup()` layout for those native routes. Screens that are still Blade stay reachable with the web-view bridge (`exitToWeb` in the conversion skill) until they are converted.
5. When the settings screen becomes native, raise `nativephp/mobile-geolocation` from 1.x to 2.x. The plugin page says 2.x is the native-UI generation.
6. Change `#[OnNative]` to the native `#[On]` attribute on a class only when that class extends `NativeComponent`.
7. Add `php artisan native:make-test` coverage for each converted screen. Keep the `Http::fake()` tests from implementation step 2 for `ApiClient`.
8. Rebuild with `php artisan native:run` after each plugin or screen batch. PHP and Blade changes inside an already installed app do not appear until the bundle is regenerated.

Do not delete `app/Livewire/CustomersTable.php` or the other web Livewire classes when the mobile Livewire classes (`app/Livewire/Mobile/*`) are replaced.

### Phase H — Store build

1. Set `APP_ENV=production` and `APP_DEBUG=false` for the package command. From 4.5 this is required for a public Play or App Store release.
2. Increment `NATIVEPHP_APP_VERSION_CODE`. Play rejects an upload whose code is not higher than the previous one.
3. Confirm `cleanup_env_keys` in `config/nativephp.php` covers secrets present in that production `.env` (`STRIPE_KEY` and `MAIL_PASSWORD` are outside the current patterns).
4. Confirm the baseline migration will not create `admin@example.com` / `password` on a production database (section 3, security).
5. Package with the NativePHP release command documented for the installed 4.x version (`php artisan native:release` is what this repo's README already lists; re-check `php artisan list` after the upgrade in case the command was renamed).
6. A web deploy does not update installed apps. Ship a new binary.

### Upgrade checklist

- [ ] PHP 8.4 on the CLI (`php -v`)
- [ ] `composer.lock` shows `nativephp/mobile` 4.5 or newer
- [ ] `nativephp/mobile-system` is not installed
- [ ] Camera, biometrics, geolocation 1.x, Firebase, and secure storage are required and listed by `native:plugin:list`
- [ ] `php artisan native:install --force` has been run, and `nativephp.lock` shows PHP 8.4
- [ ] `NATIVEPHP_START_URL` points at the native web-view route
- [ ] `npm run build` (or `native:run --vite`) so Tailwind exists in the web view
- [ ] `php artisan test` passes
- [ ] Web login and web dashboard still work
- [ ] Device login reaches the existing Blade dashboard
- [ ] Phase G screens each have a `Route::native()` route and a device check before the old Blade route is removed

### Agent prompt

Paste this to an agent in this repository. It runs phases A–F only. Phases G and H stay out until you ask for them.

```text
Upgrade this Laravel app from nativephp/mobile 3.3.7 to v4 by following
outputs/project-improvement-plan.md section 6, phases A through F only.
Stop after phase F. Do not start phase G (EDGE screen conversion) or phase H
(store build).

Read these before editing:
- https://nativephp.com/docs/mobile/4/getting-started/upgrade-guide
- https://nativephp.com/docs/mobile/4/architecture/super-native
- https://nativephp.com/docs/mobile/4/plugins/using-plugins
- https://github.com/NativePHP/mobile-starter/blob/main/composer.json
Re-check the starter's nativephp/mobile constraint and match it if it is no
longer ^4.5. Also re-read the geolocation plugin page before requiring
nativephp/mobile-geolocation.

Repository facts you must preserve:
- Web portal stays on Livewire. Do not remove livewire/livewire or delete
  app/Livewire/CustomersTable.php, ProjectsTable.php, UsersTable.php, or
  NotificationBell.php.
- Existing Blade mobile routes stay in app/Modules/Mobile/routes/mobile.php.
- Put Route::native() only in a root routes/mobile.php. ModuleServiceProvider
  loads the module mobile.php file on every request, including php artisan serve.
- Keep #[OnNative] on app/Livewire/Mobile/ProfileForm.php and DeviceSettings.php
  while those classes remain Livewire components.
- Do not install nativephp/mobile-device, mobile-dialog, mobile-file, or
  mobile-system. System is inside nativephp/mobile v4. This lockfile does not
  have those four packages, so skip native:plugin:uninstall --core-v4.
- Pin nativephp/mobile-geolocation to ^1.0. Version 2.x is for native UI and
  must wait until phase G.

Work in this order:
A. Create an upgrade branch. Record the locked nativephp/mobile version and
   nativephp.lock. Run php artisan test. If tests fail, fix them before any
   NativePHP change. Do not commit unless I ask.
B. Require PHP 8.4. Run php -v. If it is not 8.4 or newer, stop and tell me
   how to switch Laragon to PHP 8.4. Only then change composer.json php to ^8.4.
   Do not composer update on PHP 8.3.
C. Do not invent a NativePHP license. If plugins.nativephp.com credentials are
   missing, stop and ask me for the account email and license key. Configure
   them with composer config so they land in auth.json. Never commit auth.json,
   .env, google-services.json, or GoogleService-Info.plist.
D. composer require nativephp/mobile:^4.5 nativephp/mobile-camera
   nativephp/mobile-biometrics nativephp/mobile-geolocation:^1.0
   nativephp/mobile-firebase nativephp/mobile-secure-storage
   Then vendor:publish the nativephp plugins provider, native:plugin:register
   each of those five packages, and native:plugin:list.
   Run php artisan native:install --force.
   Add one native route whose view is a full-screen web view of "/".
   Set NATIVEPHP_START_URL to that route. Leave routes/web.php redirect behavior
   as it is. Run npm run build.
   Leave APP_ENV=local.
E. Run php artisan test. Confirm web login, web dashboard, and /mobile/login
   still render. Report any failure with the command output.
F. Do not run php artisan native:run until I name the platform (android or ios).
   Do not run a store release. Do not set APP_ENV=production.

Done when all of these are true:
- composer show nativephp/mobile is 4.5 or newer
- nativephp.lock shows PHP 8.4
- native:plugin:list includes camera, biometrics, geolocation 1.x, firebase,
  and secure-storage, and does not include mobile-system
- php artisan test passes
- the web portal Livewire screens are unchanged
- /mobile Blade routes still exist and are what the web view loads

If a premium plugin cannot be installed, keep the package upgrade and the web
view working, and list the exact facade calls that will fail until that plugin
is registered. Do not rewrite those screens to hide the missing plugin.
```

## 7. Risks, unknowns, and product-owner input

**Unknowns**

- This review did not boot the app, run PHPUnit, or build an APK or IPA. Behavior above is from source, lockfiles, and public NativePHP files.
- No `nativephp/android` or `nativephp/ios` directory is in the checkout, so Gradle config, the real application id baked into a previous build, and the shell's SQLite path were not opened.
- Whether `nativephp/mobile` 4.x installs from Packagist, from GitHub, or only through `plugins.nativephp.com` with a license was not verified by an install.
- `kitchen-sink-mobile` on branch `2.x` is an older demo. `super-native` is the v4 UI demo that was readable. A `main` branch of kitchen-sink with different contents was not separately confirmed beyond the API default ref of `2.x`.
- The `mobile-ui` README's first code sample (`NativeUI::execute`) looks generated and disagrees with the EDGE documentation later in the same file. Follow the EDGE sections and the starter's `Route::native()` usage, and confirm against the installed package after an upgrade.
- ICU disabled in `nativephp.lock` was not traced to a runtime failure.

**Risks**

- Jumping to SuperNative by rewriting every Blade screen at once will stall the client bugfixes. The web view remains a supported rendering path in the v4 docs.
- Baking `MOBILE_API_BASE_URL` into the binary means an API host change requires a new build. That is already how `ApiClient` is written.
- The baseline migration runs on whatever database `migrate` sees. On a fresh production web database it creates a known admin password. On device it creates a local admin that the API client does not use, while web login routes are still in the bundle.
- Stale permission snapshots can show buttons the API will reject. That is a UX bug as long as policies stay on the API. It becomes a security bug only if a future mobile path writes through the local models and skips policies.
- One `fcm_token` column silently drops every device except the last enrollment.

**Needs a product decision**

- Should the mobile UI stay a web view on the current architecture, or should screens move to SuperNative EDGE components?
- Is offline read access required, or is a clear offline error enough? Are offline writes required?
- Is biometric lock a real gate, or should the control be removed?
- Which write actions belong on the phone: edit and delete for customers and projects, password change, password reset?
- Should the server send push messages, and may one user have more than one device?
- Should email and push open `dummyapp://` links?
- Is Stripe billing in scope for this product? Cashier is installed and unused.
- What is the production API base URL, the store application id, and the git remote that CHANGELOG should link to?
- Is iPad or landscape support required? Both are turned off in config.
- Should geolocation remain a settings demo, or does a record need a location?

## 8. NativePHP reference repositories

Organization index: [https://github.com/orgs/NativePHP/repositories](https://github.com/orgs/NativePHP/repositories)

Used for this plan:

| Repository | Role |
| --- | --- |
| [NativePHP/mobile-air](https://github.com/NativePHP/mobile-air) | Mobile framework. Locked here as `nativephp/mobile` 3.3.7 |
| [NativePHP/mobile-starter](https://github.com/NativePHP/mobile-starter) | Current starter (`nativephp/mobile` ^4.5, `Route::native`, CI workflows) |
| [NativePHP/mobile-ui](https://github.com/NativePHP/mobile-ui) | EDGE component plugin (theming, accessibility labels, lists, pickers) |
| [NativePHP/super-native](https://github.com/NativePHP/super-native) | v4 demo app and tab-layout routes |
| [NativePHP/kitchen-sink-mobile](https://github.com/NativePHP/kitchen-sink-mobile) | Older mobile demo (`2.x`: Laravel 12, Flux, web-view era) |
| [NativePHP/mobile-camera](https://github.com/NativePHP/mobile-camera) | Camera and gallery plugin, plus test helpers |
| [NativePHP/mobile-network](https://github.com/NativePHP/mobile-network) | Connectivity status plugin |
| [NativePHP/mobile-device](https://github.com/NativePHP/mobile-device) | Device plugin (listed; README body not required for the findings above) |
| [NativePHP/mobile-system](https://github.com/NativePHP/mobile-system) | System plugin (listed; not compared line by line) |
| [NativePHP/jump](https://github.com/NativePHP/jump) | On-device preview without Xcode or Android Studio. Not used by this repo |

Also public and not used as design input: [NativePHP/laravel](https://github.com/NativePHP/laravel) and [NativePHP/electron](https://github.com/NativePHP/electron) are archived desktop packages. [NativePHP/desktop](https://github.com/NativePHP/desktop) is the desktop product and is out of scope for this mobile plan.

Docs referenced from those repositories:

- [https://nativephp.com/docs/mobile/4/getting-started/upgrade-guide](https://nativephp.com/docs/mobile/4/getting-started/upgrade-guide)
- [https://nativephp.com/docs/mobile/4/plugins/using-plugins](https://nativephp.com/docs/mobile/4/plugins/using-plugins)
- [https://nativephp.com/docs/mobile/4/architecture/about-the-new-architecture](https://nativephp.com/docs/mobile/4/architecture/about-the-new-architecture)
- [https://nativephp.com/docs/mobile/4/architecture/super-native](https://nativephp.com/docs/mobile/4/architecture/super-native)
- [https://nativephp.com/docs/mobile/4/architecture/embedded-php](https://nativephp.com/docs/mobile/4/architecture/embedded-php)
