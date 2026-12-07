# Implementation status

Legend: `[x]` done and verified, `[~]` in progress, `[ ]` not started, `[!]` blocked.
Only tick an item when the code exists, tests pass and the docs describe it.
Decision references (D1–D6, A1–A12) point to `DECISIONS.md`.

Last updated: 2026-12-07 (Phase 1 complete on branch `feature/ecommerce-phase-1`,
waiting for owner review before merging into `master`).

## Test suites

| Suite | Command | Status 2026-12-07 |
| --- | --- | --- |
| Main (SQLite in memory) | `php artisan test` | 72 passed |
| MySQL (database `dummy_testing`) | `composer test-mysql` | 3 passed |

## Existing functionality (pre-transformation, working)

- [x] Staff web login, logout, password reset, email verification
- [x] Dashboard with CRM statistics, recent activity, upcoming deadlines
- [x] CRM customers: list, search, status filter, create, edit, soft delete (to be retired, D1)
- [x] CRM projects: list, filters, create, edit, delete, assignee notification (to be retired, D1)
- [x] Staff users and roles management, permission matrix
- [x] Notifications (database + mail), header bell
- [x] Settings (typed key/value)
- [x] Staff REST API (now under `/api/v1/admin`, legacy `/api/v1` until Phase 4)
- [x] Staff mobile app (NativePHP 4.6.1, WebView boot mode), camera avatar (to be replaced, D4)
- [x] Laravel Telescope for local development (never registered inside the mobile shell)

## Phase 0 — Housekeeping and continuity system  `[x] complete 2026-12-07`

- [x] Review existing Git changes
- [x] Protect the NativePHP upgrade work in commits `aa28270` and `9bb7f63`
- [x] Create `CLAUDE.md` and the `docs/ecommerce/` documentation set
- [x] Record architecture decisions A1–A8
- [x] Merge `upgrade/nativephp-mobile-v4` into `master` (fast-forward) and push to `origin`
- [x] Move `origin` to `https://github.com/dharitmn/laravel-dummy-app.git`
- [x] Record owner decisions D1–D6 as Approved, with implementation approaches
- [x] Update overview, architecture, database schema, API docs and this checklist for D1–D6

## Phase 1 — Foundation  `[x] complete 2026-12-07, awaiting owner review`

Branch: `feature/ecommerce-phase-1`.

- [x] 1.1 Staff tokens: `staff` ability, per-token expiry (30 days, configurable), daily
      `sanctum:prune-expired`; audience middleware (A9) instead of plain Sanctum
      abilities — `d7e3184`
- [x] 1.2 Staff API served under `/api/v1/admin/*` and the legacy `/api/v1`; staff app
      `ApiClient` switched to `/admin`; route file convention (A11) — `d7e3184`
- [x] 1.3 Account module: `shopper_accounts`, `shopper_password_reset_tokens`,
      `ShopperAccount` model and factory, `customer` guard, provider and password broker — `b7c3ce3`
- [x] 1.4 Shopper API: `POST /register`, `POST /login`, `POST /logout`, `GET /me` with the
      `shopper` ability, 60-day expiry, rate limits — `b7c3ce3`
- [x] 1.5 Separation tests: tokens, logins and web sessions cannot cross audiences; staff
      web routes pinned to `auth:web` / `guest:web` — `b7c3ce3`
- [x] 1.6 Staff roles: super-admin (all permissions, A10), product-manager,
      inventory-manager, order-manager, support, marketing; super-admin protections;
      `staff:grant-super-admin` command — `6995c3f`
- [x] 1.7 Store settings: INR (old USD default migrated), seller GSTIN and state, GST and
      cash-on-delivery settings with validation; `config/india.php` (A12) — `8b197ff`
- [x] 1.8 Mobile bundle hardening: secrets stripped from the bundled `.env`; no default
      admin on phones — `9c341bf`
- [x] 1.9 MySQL test suite (`phpunit.mysql.xml`, `composer test-mysql`) with a guard that
      only allows `*_testing` databases — `1d9f7af`, `8eb250f`
- [x] 1.10 Docs updated; main and MySQL suites green; migrations applied to the local dev
      database and smoke-tested on `dummy.test` (portal pages, staff API on both
      prefixes, shopper API guards)
- [ ] Owner review, then merge `feature/ecommerce-phase-1` into `master` and push

## Phase 2 — Catalog

- [ ] Migrations: hsn_codes, categories, brands, products, product_images, attributes,
      attribute_values, product_variants, variant_attribute_values
- [ ] Catalog services (create, update, publish, variants, images)
- [ ] Admin screens: HSN codes and GST rates, categories, brands, attributes, products with
      variants and images
- [ ] Regrouped admin sidebar (Dashboard, Catalog, Sales, Inventory, Payments and
      Fulfilment, Marketing, System); CRM links stay until D1 web retirement
- [ ] Catalog permissions, granted to product-manager; policies
- [ ] Decide how later phases update role permissions (K19)
- [ ] Tests: product CRUD, category tree, variant management, HSN assignment

## Phase 3 — Inventory

- [ ] Migrations: warehouses (one default), inventories, stock_movements
- [ ] Stock adjustment service with movement ledger
- [ ] Low-stock alerts
- [ ] Admin screens: stock levels, adjustments, movements
- [ ] Tests: adjustments; concurrent stock protection in the MySQL suite

## Phase 4 — Commerce engine and customer API

- [ ] Shopper profile and addresses (with GST state code and optional GSTIN)
- [ ] Shopper password reset endpoints with their own notification (K18)
- [ ] Cart (guest and shopper, merge on login) and wishlist
- [ ] GST `TaxService` (CGST+SGST or IGST), flat-rate shipping, coupon engine
- [ ] Checkout quote and order placement with stock locking and idempotency key
- [ ] Payment gateway contract; `fake`, `razorpay` and `cod` drivers (Stripe later, D3)
- [ ] Razorpay order creation, signature verification, webhooks with event ledger, refunds
- [ ] Order lifecycle, cancellation, returns; shipments
- [ ] Customer API endpoints (see `API_DOCUMENTATION.md`); legacy unprefixed staff routes removed
- [ ] Tests: cart, coupons, GST calculation (intra and inter state), checkout totals,
      order creation, payment verification, duplicate webhooks, cancellation, refunds,
      data isolation, API auth

## Phase 5 — Admin sales operations and dashboard

- [ ] Orders, payments, refunds, shipments, shopper customers, reviews
- [ ] Marketing: coupons, discounts, banners, featured products
- [ ] GST tax invoices with sequential numbering (format to confirm with the owner)
- [ ] Commerce dashboard: revenue, orders, top products, low stock, charts
- [ ] Reports and activity logs
- [ ] CRM web retirement (D1): back up CRM tables, add `crm.web_enabled` flag, hide CRM
      navigation and dashboard widgets, verify, document the rollback
- [ ] Tests: admin permission checks, CRM flag on and off

## Phase 6 — Storefront website

- [ ] Storefront layout, home, categories, listing, search and filters, product page
- [ ] Shopper registration and login on the `customer` guard
- [ ] Cart, wishlist, checkout with Razorpay and cash on delivery, account dashboard,
      order history and tracking

## Phase 7 — Customer mobile app

- [ ] Tag `staff-mobile-app-final`; remove staff `/mobile/*` screens; `crm.api_enabled=false` (D1, D4)
- [ ] Native EDGE screens: splash, onboarding, auth, home, catalog, product, cart,
      checkout, orders, profile
- [ ] Offline cart and product cache on device; connectivity handling; deep links
- [ ] Review bundle exclusions for admin code (K2)
- [ ] Written evaluation of the secure storage, push and biometrics plugins (D5)

## Phase 8 — Production readiness

- [ ] Release gate: API tokens stored in secure storage on the device (D5)
- [ ] Revoke pre-Phase-1 tokens (K1); remove the default admin seed (K17)
- [ ] Restrict trusted proxies (K4); security review; query optimization
- [ ] Queue workers, logging, monitoring, backups
- [ ] Deployment; mobile release builds (`APP_ENV=production`) and store publishing
