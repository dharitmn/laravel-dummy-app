# Implementation status

Legend: `[x]` done and verified, `[~]` in progress, `[ ]` not started, `[!]` blocked.
Only tick an item when the code exists, tests pass and the docs describe it.
Decision references (D1–D6, A1–A8) point to `DECISIONS.md`.

Last updated: 2026-12-07 (Phase 0 complete, Phase 1 ready to start).

## Existing functionality (pre-transformation, working)

- [x] Staff web login, logout, password reset, email verification
- [x] Dashboard with CRM statistics, recent activity, upcoming deadlines
- [x] CRM customers: list, search, status filter, create, edit, soft delete (to be retired, D1)
- [x] CRM projects: list, filters, create, edit, delete, assignee notification (to be retired, D1)
- [x] Staff users and roles management, permission matrix (admin, manager, staff)
- [x] Notifications (database + mail), header bell
- [x] Settings (typed key/value)
- [x] REST API `/api/v1` for the above (Sanctum tokens)
- [x] Staff mobile app (NativePHP 4.6.1, WebView boot mode), camera avatar (to be replaced, D4)
- [x] Laravel Telescope for local development (never registered inside the mobile shell)
- [x] Test suite: 26 tests passing (SQLite in memory)

## Phase 0 — Housekeeping and continuity system  `[x] complete 2026-12-07`

- [x] Review existing Git changes
- [x] Protect the NativePHP upgrade work in commits `aa28270` and `9bb7f63`
- [x] Create `CLAUDE.md` and the `docs/ecommerce/` documentation set
- [x] Record architecture decisions A1–A8
- [x] Merge `upgrade/nativephp-mobile-v4` into `master` (fast-forward) and push to `origin`
- [x] Move `origin` to `https://github.com/dharitmn/laravel-dummy-app.git`
- [x] Record owner decisions D1–D6 as Approved, with implementation approaches
- [x] Update overview, architecture, database schema, API docs and this checklist for D1–D6

## Phase 1 — Foundation  `[ ] ready to start`

Branch: `feature/ecommerce-phase-1`.

- [ ] 1.1 Staff token abilities and expiry: `staff` ability, per-token expiry, Sanctum
      `abilities`/`ability` middleware aliases, scheduled `sanctum:prune-expired` (D2, K1)
- [ ] 1.2 Staff API also served under `/api/v1/admin/*` with `abilities:staff`; staff mobile
      app `ApiClient` switched to the `/admin` prefix (D4)
- [ ] 1.3 Account module: `shopper_accounts` and `shopper_password_reset_tokens`
      migrations, `ShopperAccount` model and factory, `customer` guard, `shopper_accounts`
      provider and password broker (D2)
- [ ] 1.4 Shopper API: `POST /register`, `POST /login`, `POST /logout`, `GET /me` with the
      `shopper` ability, expiry and rate limiting (D2)
- [ ] 1.5 Separation tests: shopper token rejected on staff routes, staff token rejected on
      shopper routes, `web` and `customer` sessions isolated (D2)
- [ ] 1.6 Staff role skeleton: super-admin bypass through `Gate::before`, roles
      product-manager, inventory-manager, order-manager, support, marketing (permissions
      added per phase)
- [ ] 1.7 Store settings: `app.currency` to INR (only if still USD), `store.*` seller and
      GST settings, `tax.*`, `payments.cod_*` keys; settings page fields (D3, D6)
- [ ] 1.8 Mobile bundle hardening: add `*_PASSWORD`, `*_TOKEN`, `MAIL_USERNAME`,
      `STRIPE_*`, `RAZORPAY_*` to `cleanup_env_keys`; stop the baseline seed migration
      creating an admin user on phones (K2, K3)
- [ ] 1.9 MySQL test connection and a `mysql` test group for concurrency tests (K13)
- [ ] 1.10 Docs updated, full test suite green, phase reviewed by the owner

## Phase 2 — Catalog

- [ ] Migrations: hsn_codes, categories, brands, products, product_images, attributes,
      attribute_values, product_variants, variant_attribute_values
- [ ] Catalog services (create, update, publish, variants, images)
- [ ] Admin screens: HSN codes and GST rates, categories, brands, attributes, products with
      variants and images
- [ ] Regrouped admin sidebar (Dashboard, Catalog, Sales, Inventory, Payments and
      Fulfilment, Marketing, System); CRM links stay until D1 web retirement
- [ ] Catalog permissions and policies
- [ ] Tests: product CRUD, category tree, variant management, HSN assignment

## Phase 3 — Inventory

- [ ] Migrations: warehouses (one default), inventories, stock_movements
- [ ] Stock adjustment service with movement ledger
- [ ] Low-stock alerts
- [ ] Admin screens: stock levels, adjustments, movements
- [ ] Tests: adjustments, concurrent stock protection (MySQL group)

## Phase 4 — Commerce engine and customer API

- [ ] Shopper profile and addresses (with GST state code and optional GSTIN)
- [ ] Cart (guest and shopper, merge on login) and wishlist
- [ ] GST `TaxService` (CGST+SGST or IGST), flat-rate shipping, coupon engine
- [ ] Checkout quote and order placement with stock locking and idempotency key
- [ ] Payment gateway contract; `fake`, `razorpay` and `cod` drivers (Stripe later, D3)
- [ ] Razorpay order creation, signature verification, webhooks with event ledger, refunds
- [ ] Order lifecycle, cancellation, returns; shipments
- [ ] Customer API endpoints (see `API_DOCUMENTATION.md`); unprefixed staff routes removed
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
- [ ] Written evaluation of the secure storage, push and biometrics plugins (D5)

## Phase 8 — Production readiness

- [ ] Release gate: API tokens stored in secure storage on the device (D5)
- [ ] Restrict trusted proxies (K4); security review; query optimization
- [ ] Queue workers, logging, monitoring, backups
- [ ] Deployment; mobile release builds (`APP_ENV=production`) and store publishing
