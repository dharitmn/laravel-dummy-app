# Next steps

Last updated: 2026-12-08, during Phase 7 (after 7.3). Rewrite this file at the end of every
session.

## Current position

- Phases 0–6 are merged into `master`. Branch `docs/phase-6-merged` (records the Phase 6
  merge, docs only) may still be waiting for the owner's merge.
- **Phase 7 is on `feature/ecommerce-phase-7`, pushed:**
  - 7.0 audit; D12 approved; D13 approved 2026-12-08 (WebView app, encrypted token).
  - 7.1 staff mobile app removed (tag `staff-mobile-app-final` keeps the last version).
  - 7.2 CRM code retired; CRM tables and rows kept; `crm:backup` / `crm:restore` work.
  - 7.3 customer app built: `app/Modules/MobileApp`, screens under `/app` in
    `routes/mobile.php`, views in `resources/views/app`, tests in `tests/Feature/MobileApp`.
- `gh` is not installed on the development machine: give the owner compare links.
- The local dev database `dummy` has not run migration `2026_12_08_700001` (it deletes the
  CRM permissions). Run `php artisan migrate` there when convenient.
- The local `.env` still has `NATIVEPHP_START_URL=/mobile/dashboard` (K46): set it to
  `/app`. It now has `MOBILE_API_INTERNAL_URL=http://dummy.test` for browser previews.

## Next task 1 — owner: Android device check (7.4)

`native:run` is run from the owner's terminal (Claude's runs were refused before).

1. In `.env`: `NATIVEPHP_START_URL=/app`, `MOBILE_API_BASE_URL` = the public tunnel or
   server URL (K10), and make sure the server has published products and a shipping method.
2. `npm run build`, then `php artisan native:run android`, then
   `adb shell pm clear com.new.dummy` if an older build was installed (K5).
3. Walk through: onboarding, register or sign in, home, search, product, add to cart as a
   guest then sign in (the cart joins the account), address, checkout with cash on
   delivery and with Razorpay test mode, orders, cancel, sign out; airplane mode on a
   screen seen before (offline notice) and on a new one (offline page); close and reopen
   the app (still signed in); `adb shell am start -a android.intent.action.VIEW -d
   "dummyapp://products/{slug}"` opens the product screen.
4. Report problems; they are fixed on this branch before the merge (update K45).

## Next task 2 — Phase 7 close

After the device check: update K45, IMPLEMENTATION_STATUS and the changelogs, open the
pull request from the compare link, and wait for the owner's merge. Then Phase 8
(production readiness, see IMPLEMENTATION_STATUS), including K2 (device-only module list so
admin code is not bundled), `/.well-known/assetlinks.json` for https App Links (K49), and
the plugin purchases the owner chooses from the D5 evaluation.

Rules that still apply: do not install the premium plugins or `nativephp/mobile-device`,
`mobile-dialog`, `mobile-file` or `mobile-system`, and do not invent a licence. Do not set
`APP_ENV=production` or run a store release. Every migration must run on MySQL and SQLite.
Never run `migrate:fresh` by hand (K27).

## How the customer app works (for the next developer)

- Read `ARCHITECTURE.md` "Mobile app", `API_DOCUMENTATION.md` Part 4 and D13.
- Screens never touch the phone's database: they call `ShopApi` (shopper API). Add a screen
  by adding a route under `/app` in `routes/mobile.php`, a controller method in
  `app/Modules/MobileApp/Http/Controllers` and a view in `resources/views/app`.
- Tests: extend `Tests\Feature\MobileApp\CustomerAppTestCase`; take real answers with
  `fromServer()` and give them to the app with `fakeShop()`.
- Browser preview on the development machine: `/app` is not served by Laragon. Run
  `JUMP_BRIDGE_PORT=3002 NATIVEPHP_PLATFORM=preview php artisan serve --port=8123` (bash)
  with `MOBILE_API_INTERNAL_URL=http://dummy.test` in `.env`, and open
  `http://localhost:8123/app`. The preview's credentials file is
  `storage/app/private/customer-app.credentials`; delete it afterwards.

## Owner deployment notes for Phase 7 (when merged)

1. Back up first: `php artisan crm:backup {folder outside the app}`. Keep the file and the
   printed SHA-256 with the server backups.
2. `git pull`, `composer install --no-dev`, `npm run build`, `php artisan migrate` (one
   migration, `700001`, deletes the `customers.*` and `projects.*` permissions; rollback with
   `php artisan migrate:rollback --step=1` restores the default grants), then
   `php artisan optimize:clear`.
3. Remove `CRM_WEB_ENABLED` and `CRM_API_ENABLED` from `.env` if present; nothing reads them.
4. Staff phones with the old staff app stop working against this server (its screens and
   endpoints are gone). Uninstall it.
5. Nothing on the server serves `/app`; the customer app is a separate build.

Still open from earlier phases: Phase 6 and Phase 5 deployment steps if not done, queue
worker and scheduler on every server (K28), Razorpay test keys and a paid, failed and
refunded test payment (K31), storefront sitemap and robots rules (K41), line-level returns
(K29), shopper blocking (K38), review editing (K42), the first super-admin
(`php artisan staff:grant-super-admin`).

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and give the owner the compare link for the pull
request.
