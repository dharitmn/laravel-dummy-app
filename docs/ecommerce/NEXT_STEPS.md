# Next steps

Last updated: 2026-12-08, during Phase 7 (after 7.2). Rewrite this file at the end of every
session.

## Current position

- Phases 0–6 are merged into `master`. Branch `docs/phase-6-merged` (records the Phase 6
  merge, docs only) may still be waiting for the owner's merge.
- **Phase 7 is in progress** on `feature/ecommerce-phase-7`, pushed:
  - 7.0 audit, decisions D12 (approved) and D13 (pending).
  - 7.1 staff mobile app removed (tag `staff-mobile-app-final` keeps the last version).
  - 7.2 CRM code retired; CRM tables and rows kept; `crm:backup` / `crm:restore` work.
- **The customer app is blocked on decision D13** (see `DECISIONS.md`). Nothing of the app
  is built yet (K45).
- `gh` is not installed on the development machine: give the owner compare links.
- The local dev database `dummy` has not run migration `2026_12_08_700001` (it deletes the
  CRM permissions). Run `php artisan migrate` there when convenient.
- The local `.env` still has `NATIVEPHP_START_URL=/mobile/dashboard` (K46): set it to `/`.

## Next task 1 — owner: answer D13

1. **Screens.** (a) WebView app: mobile screens rendered by the Laravel inside the app,
   shown in the WebView, data from `/api/v1`; works with NativePHP core only. Or (b) native
   screens with the `nativephp/native-ui` plugin, after the owner checks its licence and
   installs it.
2. **Token storage.** (a) Shopper token kept only in app-private storage, encrypted with the
   Keystore/Keychain-held device `APP_KEY`, accepted as the alternative under D5. Or (b) the
   same for development, keeping the D5 release gate for the premium secure-storage plugin.

## Next task 2 — Phase 7.3 onwards (after D13 is answered)

Read `DECISIONS.md` D4, D5, D12, D13, `ARCHITECTURE.md` "Mobile" and "Mobile app", and
`KNOWN_ISSUES.md` K2, K8–K11, K45, K46 first. Verify every NativePHP feature in
`vendor/nativephp/mobile` before using it.

1. App screens in the root `routes/mobile.php` (loaded only inside the native runtime, in
   tests and under `native:*`): onboarding, sign-in and registration, home (`GET /home`),
   categories, listing with search and filters, product with variants and reviews, cart,
   wishlist, addresses, checkout with Razorpay and cash on delivery, orders with tracking,
   cancel and invoice, profile. Every screen calls `/api/v1` with a `shopper` token; no
   pricing, stock, tax or payment rule is written in the app.
2. Token handling as decided in D13; never in plain files or logs.
3. Offline handling: cached product data and cart view on the phone's SQLite database;
   clear messages when the server cannot be reached.
4. Deep links (`deeplink_scheme`, `deeplink_host`, `deeplink_paths` in
   `config/nativephp.php`) to product and order screens.
5. Bundle exclusions so admin code is not shipped to phones (K2).
6. Written evaluation of the secure storage, push and biometrics plugins (D5).
7. Tests for every screen route and the token handling; then a device check with
   `php artisan native:run android` (the owner allowed Android).

Do not install the premium plugins or `nativephp/mobile-device`, `mobile-dialog`,
`mobile-file` or `mobile-system`, and do not invent a licence. Do not set
`APP_ENV=production` or run a store release. Every migration must run on MySQL and SQLite.
Never run `migrate:fresh` by hand (K27).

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

Still open from earlier phases: Phase 6 and Phase 5 deployment steps if not done, queue
worker and scheduler on every server (K28), Razorpay test keys and a paid, failed and
refunded test payment (K31), storefront sitemap and robots rules (K41), line-level returns
(K29), shopper blocking (K38), review editing (K42), the first super-admin
(`php artisan staff:grant-super-admin`).

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and give the owner the compare link for the pull
request.
