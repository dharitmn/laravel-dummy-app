# Next steps

Last updated: 2026-12-07, at the end of Phase 5. Rewrite this file at the end of every
session.

## Current position

- Phases 0–4 and the Phase 4 wrap-up are merged into `master` (pull requests #1–#5).
- Phase 5 (admin sales operations and dashboard) is complete on
  `feature/ecommerce-phase-5`: commits `6bc0770` (5.1) to `66af49f` (5.8) plus the
  top-products and documentation commit. **Not merged yet.** Details in
  `IMPLEMENTATION_STATUS.md` and `CHANGELOG.md`.
- Main suite and MySQL suite pass (counts in `IMPLEMENTATION_STATUS.md`).
- The local dev database `dummy` has every Phase 5 migration applied. The CRM switch is on
  (`CRM_WEB_ENABLED` and `CRM_API_ENABLED` unset, default `true`).
- Phase 6 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — owner: review and merge Phase 5, then deploy

1. Open a pull request from `feature/ecommerce-phase-5` into `master`
   (`https://github.com/dharitmn/laravel-dummy-app/compare/master...feature/ecommerce-phase-5`;
   `gh` is not installed on the development machine), review, merge.
2. On each server after the merge: `git pull`, `composer install --no-dev`,
   `npm run build`, `php artisan migrate` (four additive migrations `500001`–`500004`:
   permissions, invoice settings, `banners`, `invoices` and `invoice_sequences`), then
   `php artisan optimize:clear` (or `optimize` if routes and config are cached).
3. Run `php artisan invoices:issue-missing` once, so orders shipped before Phase 5 get
   their invoice (K39). Safe to run again.
4. Under Settings, fill in the store address and check the seller GSTIN and state, the
   invoice prefix (`INV` by default, at most 4 characters; it cannot change the numbers
   already issued) and, if shipping is taxed, the shipping SAC code (the accountant
   confirms it; often `996812`). Invoices store a snapshot, so do this before the first
   shipment.
5. Set `SHOP_TIMEZONE` in `.env` only if the store is not on India time (default
   `Asia/Kolkata`).
6. Still open from Phase 4: queue worker and scheduler on every server (K28), Razorpay test
   keys and one paid, failed and refunded test payment (K31).

## Next task 2 — owner: switch the CRM web portal off (decision D1)

Do this when the owner is ready; nothing is deleted and it can be undone at once.

1. Back up first, to a folder **outside** the application:
   `php artisan crm:backup /var/backups/crm` (Windows: `php artisan crm:backup D:\backups\crm`).
   It prints the row counts and the file's SHA-256. Keep the file and the hash with the
   server backups.
2. Set `CRM_WEB_ENABLED=false` in `.env`, then `php artisan config:clear` (or
   `config:cache`). The CRM links, pages and dashboard numbers disappear; the pages answer
   404. Leave `CRM_API_ENABLED=true` while the staff mobile app is still in use (it is
   switched off in Phase 7).
3. Check: sign in as an admin, the sidebar has no CRM group, `/customers` answers 404, the
   dashboard shows the commerce cards.
4. Rollback: set `CRM_WEB_ENABLED=true` and clear the config. The data never left the
   database. If rows were ever lost, `php artisan crm:restore {backup file}` puts back the
   missing ones without touching existing rows.

## Questions for the owner (before or during Phase 6)

- **Storefront address.** The admin portal answers at the site root today (`/dashboard`,
  `/orders`, ...). Should the storefront take the root of the same domain (with the admin
  moved under `/admin`), or live on its own domain or subdomain? This decides the Phase 6
  route layout, so it needs an answer before Phase 6 starts.
- **Product reviews** (moved from Phase 5): only shoppers who bought the product, or any
  signed-in shopper? Published at once, or after staff approval?
- **Credit notes** (K35): needed at launch for returns and refunds after an invoice, or can
  the accountant issue them outside the system for now?
- Still open: line-level returns and cash refunds (K29), shoppers cannot be blocked (K38),
  K25 (deleting a variant that has stock), the first super-admin
  (`php artisan staff:grant-super-admin`).

## Next task 3 — Phase 6 (storefront website), after the go-ahead and the storefront address answer

Read `DECISIONS.md` D2, A16–A20 and `API_DOCUMENTATION.md` Part 2 first. The storefront is
Livewire 4 + Blade on the `customer` session guard and must call the same services as the
shopper API (`StorefrontCatalogService`, `CartService`, `PricingService`,
`OrderPlacementService`, `PaymentService`, `OrderLifecycleService`, `InvoiceService`,
`BannerService`). No business logic in components.

1. `git checkout -b feature/ecommerce-phase-6 master` (after Phase 5 is merged).
2. Storefront layout (separate from the admin layout), home with banners, featured and new
   arrivals, category pages, listing with the API's filters and sorting, search, product
   page with variants and stock.
3. Shopper registration, login, logout and password reset on the `customer` guard (web
   sessions must not cross with staff sessions; tests exist for the API, add them for the
   web).
4. Cart (guest cart in the session, merged on login), wishlist, checkout with address
   book, shipping method, coupon, quote, cash on delivery and Razorpay Checkout (the
   browser opens Razorpay; the server verifies, A17).
5. Account pages: profile, password, addresses, order history, order page with timeline,
   cancel, invoice download.
6. Product reviews if the owner answered the question above (new table, additive
   migration, D7 permission pair for moderation).
7. Tests for every page's access rules, guest versus shopper, and checkout through the fake
   gateway.

Every migration must run on MySQL and SQLite. Never run `migrate:fresh` by hand (K27).

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and give the owner the compare link for the pull
request.
