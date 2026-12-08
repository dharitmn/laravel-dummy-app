# Next steps

Last updated: 2026-12-08, at the end of Phase 6. Rewrite this file at the end of every
session.

## Current position

- Phases 0–5 and decision D9 (credit notes out of scope) are merged into `master`.
- **Phase 6 (storefront website and product reviews) is complete** on
  `feature/ecommerce-phase-6` and pushed to `origin`. It waits for the owner's review and
  merge:
  `https://github.com/dharitmn/laravel-dummy-app/compare/master...feature/ecommerce-phase-6`
  (`gh` is not installed on the development machine).
- Tests on the branch: main suite 406 passed, MySQL suite 13 passed.
- The local dev database `dummy` has every Phase 6 migration applied (`600001`
  `product_reviews`, `600002` review permissions). It has no products, orders or shoppers.
  The browser check's rows were removed. That cleanup also removed a shopper account, two
  addresses and an unpaid online order that someone created on `dummy.test` in another
  browser at the same time. Recreate them if they are still needed.
- The CRM switch is still on (`CRM_WEB_ENABLED`, `CRM_API_ENABLED` unset, default `true`).

## Next task 1 — owner: review, merge and deploy Phase 6

1. Review and merge the pull request from the compare link above.
2. On each server: `git pull`, `composer install --no-dev`, `npm run build` (the
   storefront adds many new Tailwind classes), `php artisan migrate` (two additive
   migrations, `600001` and `600002`), then `php artisan optimize:clear` (or `optimize` if
   routes and config are cached).
3. Tell staff the admin moved to `/admin` (sign-in at `/admin/login`). Old bookmarks
   redirect, but the sign-in page address changed.
4. If `SHOP_PASSWORD_RESET_URL` is set in `.env`, point it at `https://{domain}/reset-password`
   or remove it (the default is now the website page).
5. Give the marketing team the review moderation screen (`/admin/reviews`); support can
   read reviews.
6. Still open from earlier phases: Phase 5 deployment steps if not done (invoice settings,
   `invoices:issue-missing`, K39), queue worker and scheduler on every server (K28),
   Razorpay test keys and one paid, failed and refunded test payment through the website
   checkout (K31), switching the CRM web portal off (below).

## Next task 2 — owner: switch the CRM web portal off (decision D1)

Do this when the owner is ready; nothing is deleted and it can be undone at once.

1. Back up first, to a folder **outside** the application:
   `php artisan crm:backup /var/backups/crm` (Windows: `php artisan crm:backup D:\backups\crm`).
   Keep the file and the printed SHA-256 with the server backups.
2. Set `CRM_WEB_ENABLED=false` in `.env`, then `php artisan config:clear` (or
   `config:cache`). Leave `CRM_API_ENABLED=true` while the staff mobile app is in use
   (it is switched off in Phase 7).
3. Check: sign in at `/admin/login` as an admin, the sidebar has no CRM group,
   `/admin/customers` answers 404, the dashboard shows the commerce cards.
4. Rollback: set `CRM_WEB_ENABLED=true` and clear the config. If rows were ever lost,
   `php artisan crm:restore {backup file}` puts back the missing ones.

## Questions for the owner (before or during Phase 7)

- **Phase 7 go-ahead.** The customer mobile app replaces the staff app (D4). Before it
  starts: is the staff app still in use, and may the `/mobile/*` staff screens and the
  CRM API be switched off when the customer app ships?
- **Premium NativePHP plugins** (D5): secure storage is a Phase 8 release gate; push and
  biometrics need a licence. Has the purchase been decided?
- **Storefront SEO before launch** (K41): should a sitemap and robots rules be added in
  Phase 7 or Phase 8?
- Still open: line-level returns and cash refunds (K29), shoppers cannot be blocked (K38),
  K25 (deleting a variant that has stock), review editing or moderation mail (K42), the
  first super-admin (`php artisan staff:grant-super-admin`).

## Next task 3 — Phase 7 (customer mobile app), after the merge and the go-ahead

Read `DECISIONS.md` D4, D5, A21, `ARCHITECTURE.md` "Mobile app" and `KNOWN_ISSUES.md` K2,
K3, K44 first. Verify every NativePHP feature in `vendor/nativephp/mobile` before using it.

1. `git checkout -b feature/ecommerce-phase-7 master` (after Phase 6 is merged).
2. Tag the current staff app `staff-mobile-app-final`.
3. Native EDGE screens calling `/api/v1` with a `shopper` token: splash, onboarding,
   sign-in and registration, home (`GET /home`), catalog and search, product with reviews
   (`GET /products/{slug}/reviews`, `.../reviews/mine`, `POST .../reviews`), cart,
   checkout with Razorpay, orders with cancel and invoice, profile and addresses.
4. Offline cart and product cache on the phone; connectivity handling; deep links.
5. Remove the staff `/mobile/*` screens and the `/` redirect for the shell (K44); set
   `crm.api_enabled=false` once the owner agrees.
6. Review the bundle exclusions so admin code is not shipped to phones (K2).

Do not run `php artisan native:run` until the owner names the platform. Do not install
the premium plugins or invent a licence. Every migration must run on MySQL and SQLite.
Never run `migrate:fresh` by hand (K27).

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and give the owner the compare link for the pull
request.
