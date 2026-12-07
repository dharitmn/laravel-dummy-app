# Implementation status

Legend: `[x]` done and verified, `[~]` in progress, `[ ]` not started, `[!]` blocked.
Only tick an item when the code exists, tests pass and the docs describe it.

Last updated: 2026-12-07 (end of Phase 0).

## Existing functionality (pre-transformation, working)

- [x] Staff web login, logout, password reset, email verification
- [x] Dashboard with CRM statistics, recent activity, upcoming deadlines
- [x] CRM customers: list, search, status filter, create, edit, soft delete
- [x] CRM projects: list, filters, create, edit, delete, assignee notification
- [x] Staff users and roles management, permission matrix (admin, manager, staff)
- [x] Notifications (database + mail), header bell
- [x] Settings (typed key/value)
- [x] REST API `/api/v1` for the above (Sanctum tokens)
- [x] Staff mobile app (NativePHP 4.6.1, WebView boot mode), camera avatar
- [x] Laravel Telescope for local development (never registered inside the mobile shell)
- [x] Test suite: 26 tests passing (SQLite in memory)

## Phase 0 — Housekeeping and continuity system

- [x] Review existing Git changes (2026-12-07)
- [x] Protect the NativePHP upgrade work in commits `aa28270` and `9bb7f63` (2026-12-07)
- [x] Create `CLAUDE.md` and `docs/ecommerce/` documentation set (2026-12-07)
- [x] Record approved architecture decisions A1–A8 and pending decisions D1–D6 (2026-12-07)
- [x] Create this checklist (2026-12-07)
- [ ] Merge `upgrade/nativephp-mobile-v4` into `master` — waiting for owner approval
- [ ] Push to `origin` so other machines can continue — waiting for owner approval

## Phase 1 — Foundation  `[!] blocked on D1, D2, D4`

- [ ] Shopper identity model, table, guard and password broker (D1, D2)
- [ ] Shopper register, login, logout, me API with rate limiting
- [ ] Token abilities (staff vs shopper) and token expiry; prune expired tokens on schedule
- [ ] Staff role skeleton: super-admin bypass, product-manager, inventory-manager,
      order-manager, support, marketing (permissions added per phase)
- [ ] Mobile bundle hardening: extend `cleanup_env_keys` (MAIL_PASSWORD, REDIS_PASSWORD,
      payment keys); stop the baseline seed creating an admin user on phones
- [ ] MySQL test connection and test group for concurrency tests (needed by Phase 3)
- [ ] Tests for all of the above

## Phase 2 — Catalog

- [ ] Migrations: categories, brands, products, product_images, attributes,
      attribute_values, product_variants, variant_attribute_values
- [ ] Catalog services (create, update, publish, variants, images)
- [ ] Admin screens: categories, brands, attributes, products with variants and images
- [ ] Regrouped admin sidebar (Dashboard, Catalog, Sales, Inventory, Payments and
      Fulfilment, Marketing, System)
- [ ] Catalog permissions and policies
- [ ] Tests: product CRUD, category tree, variant management

## Phase 3 — Inventory

- [ ] Migrations: warehouses (one default), inventories, stock_movements
- [ ] Stock adjustment service with movement ledger
- [ ] Low-stock alerts
- [ ] Admin screens: stock levels, adjustments, movements
- [ ] Tests: adjustments, concurrent stock protection (MySQL)

## Phase 4 — Commerce engine and customer API

- [ ] Addresses
- [ ] Cart (guest and shopper, merge on login) and wishlist
- [ ] Pricing, tax and shipping calculation; coupon engine
- [ ] Checkout quote and order placement with stock locking
- [ ] Payment gateway contract; fake, Stripe, Razorpay and cash on delivery drivers (D3)
- [ ] Payment verification, webhooks with idempotency, failures, refunds
- [ ] Order lifecycle, cancellation, returns; shipments
- [ ] Customer API endpoints (see `API_DOCUMENTATION.md`); staff API moved under `/admin` (D4)
- [ ] Tests: cart, coupons, checkout calculation, order creation, payment verification,
      duplicate webhooks, cancellation, refunds, data isolation, API auth

## Phase 5 — Admin sales operations and dashboard

- [ ] Orders, payments, refunds, shipments, customers, reviews
- [ ] Marketing: coupons, discounts, banners, featured products
- [ ] Commerce dashboard: revenue, orders, top products, low stock, charts
- [ ] Reports and activity logs
- [ ] Tests: admin permission checks

## Phase 6 — Storefront website

- [ ] Storefront layout, home, categories, listing, search and filters, product page
- [ ] Cart, wishlist, checkout, account dashboard, order history and tracking

## Phase 7 — Customer mobile app

- [ ] Native EDGE screens: splash, onboarding, auth, home, catalog, product, cart,
      checkout, orders, profile
- [ ] Offline cart and product cache on device; connectivity handling; deep links
- [ ] Push, biometric login, secure token storage (D5)

## Phase 8 — Production readiness

- [ ] Security review, query optimization, queue workers, logging, monitoring, backups
- [ ] Deployment; mobile release builds (`APP_ENV=production`) and store publishing
