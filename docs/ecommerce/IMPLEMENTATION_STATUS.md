# Implementation status

Legend: `[x]` done and verified, `[~]` in progress, `[ ]` not started, `[!]` blocked.
Only tick an item when the code exists, tests pass and the docs describe it.
Decision references (D1–D15, A1–A21) point to `DECISIONS.md`.

Last updated: 2026-12-08 (Phase 7 on `feature/ecommerce-phase-7`: staff app and CRM code
retired, D12; customer WebView app built, D13; device check outstanding, K45).

## Test suites

| Suite | Command | Status 2026-12-08 |
| --- | --- | --- |
| Main (SQLite in memory) | `php artisan test` | 429 passed (`feature/ecommerce-phase-7`, after 7.3, the Customers rename and the demo catalogue) |
| MySQL (database `dummy_testing`) | `composer test-mysql` | 13 passed (runs migration `700001` on MySQL) |

## Existing functionality (pre-transformation, working)

- [x] Staff web login, logout, password reset, email verification
- [x] Dashboard with recent activity (the CRM statistics and deadlines were removed in Phase 7, D12)
- Retired in Phase 7 (D12, tag `staff-mobile-app-final`): CRM customers and projects (screens, API, permissions; tables and rows kept, `crm:backup` / `crm:restore` still work)
- [x] Staff users and roles management, permission matrix
- [x] Notifications (database + mail), header bell
- [x] Settings (typed key/value)
- [x] Staff REST API (under `/api/v1/admin`; the legacy `/api/v1` mount was removed in Phase 4.1)
- Retired in Phase 7 (D12): the staff mobile app (NativePHP 4.6.1, WebView screens under `/mobile/*`) and its push-token endpoint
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

## Phase 1 — Foundation  `[x] complete and merged 2026-12-07`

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
- [x] Owner review and merge into `master` via pull request #1 (merge commit `d187a49`)

## Phase 2 — Catalog  `[x] complete and merged 2026-12-07`

Branch: `feature/ecommerce-phase-2`.

- [x] 2.0 Owner decision on role updates: later phases only add permissions (D7, resolves
      K19); `RolePermissionSeeder::grant()` is additive and each phase migration grants only
      its own permissions — `821cc18`
- [x] 2.1 Migrations: `hsn_codes`, `categories`, `brands`, `attributes`, `attribute_values`,
      `products`, `product_variants`, `variant_attribute_values`, `product_images`
      (MySQL and SQLite) — `821cc18`
- [x] 2.2 Catalog services: HSN codes, category tree (no cycles, delete guards), brands with
      logo, attributes and values, products with first variant, variants (rules in A13),
      images, publish / unpublish / archive with publish checks — `821cc18`
- [x] 2.3 Admin screens under `/catalog`: HSN codes and GST rates, categories (tree),
      brands, attributes with values, products (list with search and filters, create with
      first variant, workspace with details, publishing, variants and images) — `821cc18`
- [x] 2.4 Catalog permissions (`hsn_codes`, `categories`, `brands`, `attributes`,
      `products` incl. `products.publish`) granted to super-admin, admin and product-manager
      (HSN codes view-only for product-manager, A13); policies — `821cc18`
- [x] 2.5 Admin sidebar regrouped into Catalog, CRM and System; a section shows only when
      the user can see one of its links. Sales, Inventory, Payments and Marketing sections
      are added by the phases that build them. CRM links stay until D1 web retirement — `821cc18`
- [x] 2.6 Tests: product CRUD, publish rules and permission, category tree, variant rules,
      HSN assignment, images, brand logos, attributes, permissions and additive grants,
      Indian money formatting; catalog tables in the MySQL suite — `821cc18`
- [x] Fixed during the phase: settings cache broke on every request after the first with
      the database cache store (A14) — `7ab20f3`; the dashboard showed CRM data to
      commerce roles without CRM permissions — `0809830`
- [x] Migrations applied to the local dev database `dummy`; CRM data unchanged (26
      customers, 38 projects). Smoke-tested on `dummy.test` as a product manager (category,
      product, publish, HSN read-only, dashboard), then the test data and account removed
- [x] Owner review and merge into `master` via pull request #2 (merge commit `bbcd69c`)

Not in Phase 2 (by plan): the public catalog API (`/api/v1/products`, `/categories`, Phase 4)
and a staff catalog API (not planned yet; add it when the staff app or an integration needs it).

## Phase 3 — Inventory  `[x] complete and merged 2026-12-07`

Branch: `feature/ecommerce-phase-3`, branched from `feature/ecommerce-phase-2` (Phase 2 was
not merged yet and inventory needs `product_variants`). Merged after Phase 2.

- [x] 3.1 Migrations: `warehouses` with one default warehouse created by the migration,
      `inventories` (variant × warehouse, unique), append-only `stock_movements`
      (MySQL and SQLite) — `28c8bc7`
- [x] 3.2 `StockService` in the new Inventory module: adjustments with a reason and stock
      counts, inside a transaction with a row lock, never below zero or below reserved, one
      ledger row per change (rules in A15) — `28c8bc7`
- [x] 3.3 Admin screens under `/inventory`: stock levels (search, low / out / in-stock
      filter), variant stock page with adjustment and threshold forms, movement history
      (type, variant and search filters); stock column on the product workspace; low and
      out-of-stock counts on the web dashboard — `28c8bc7`
- [x] 3.4 Low-stock alerts: queued `LowStockNotification` (database and mail) to active
      users with `inventory.adjust`, once per threshold crossing, after commit; per-variant
      thresholds and the store setting `inventory.low_stock_threshold` (default 5) —
      `28c8bc7`
- [x] 3.5 Permissions `inventory.view` and `inventory.adjust`, granted additively (D7) to
      super-admin, admin, inventory-manager (both) and product-manager (view), with
      `InventoryPolicy` — `28c8bc7`
- [x] 3.6 Sidebar Inventory section (Stock levels, Stock movements) — `28c8bc7`
- [x] 3.7 Tests: stock service, alerts, screens, permissions and the additive grant (44 new);
      MySQL suite proves an adjustment waits for a row locked by another connection and
      reads the committed result afterwards — `28c8bc7`
- [x] Migrations applied to the local dev database `dummy`; CRM data unchanged (26
      customers, 38 projects). Smoke-tested on `dummy.test` as an inventory and product
      manager (add stock, stock count crossing the threshold, alert queued and delivered,
      refused over-removal, product workspace column, dashboard card, movement history),
      then the test data, notifications and account removed
- [x] Owner review and merge into `master` via pull request #3 (merge commit `86fb479`);
      `master` matches the reviewed branch, both suites pass on it (176 and 9)

Not in Phase 3 (by plan): reservations, sales, cancellations and returns (Phase 4, through
`StockService`); a warehouse management screen (K24); a staff inventory API.

## Phase 4 — Commerce engine and customer API  `[x] complete and merged 2026-12-07`

Branch: `feature/ecommerce-phase-4`, from `master` after the Phase 2 and 3 merges.
Rules in decisions A16 (orders), A17 (payments), A18 (pricing and GST) and A19 (carts).

- [x] 4.1 Shopper profile, password change, password reset with its own notification and
      URL (resolves K18), address book with GST state codes and optional GSTIN; legacy
      unprefixed staff API mount removed — `add95fe`
- [x] 4.2 Public catalog API: home, categories, brands, products with filters, search,
      product by slug; only visible products, active variants and active HSN codes (K22) —
      `1986d11`
- [x] 4.3 Cart (guest token and shopper, merge on login and register, daily prune of
      expired guest carts) and wishlist — `1657506`
- [x] 4.4 Shipping methods (flat rate, free-over amount, cash on delivery flag; admin
      screens under `/shipping-methods`), coupons, `TaxService` (CGST + SGST or IGST,
      inclusive or exclusive prices, GST on shipping by setting), checkout quote; commerce
      permissions granted additively (D7, migration `400005`) — `8c66ff4`
- [x] 4.5 Order placement: idempotency key, cart and inventory row locks, cash on delivery
      sells stock, online payment reserves it, coupon use recorded under lock, order
      confirmation notification — `401021b`
- [x] 4.6 Payments: gateway contract, Razorpay and fake drivers, intent and server-side
      verification, signed webhooks with an event ledger and queued processing, automatic
      refund of late or second payments, unpaid-order expiry every five minutes, refunds
      with idempotency keys — `bc79d61`
- [x] 4.7 Order lifecycle: staff status changes, shipments with tracking, cash recorded on
      delivery, cancellation by shopper or staff with stock and refunds, returns; staff
      order API with filters and partial refunds; status notifications; checkout answers
      "try again" on lock timeouts — `2aa34d5`
- [x] 4.8 Tests: account, catalog API, cart, wishlist, coupons, GST intra and inter state,
      quote totals, order placement and idempotency, payment verification, duplicate and
      out-of-order webhooks, expiry, refunds, cancellation, returns, permissions, data
      isolation (main suite 176 → 287 with the review fixes); MySQL suite 9 → 12 (checkout waits for a locked
      inventory row and refuses stock sold meanwhile; Phase 4 tables)
- [x] 4.8 Docs: decisions A16–A19, API documentation, database schema, architecture, known
      issues K27–K34
- [x] Migrations applied to the local dev database `dummy`; CRM data unchanged (2 users,
      26 customers, 38 projects). Smoke-tested over HTTP on `dummy.test` (20 checks: shopper
      registration, address, product, cart, quote, cash on delivery checkout and replay,
      staff login, order list, staff-only access, processing → packed → shipped →
      delivered with cash recorded, refused late cancellation, online checkout, intent
      refused cleanly without Razorpay keys, cancellation releasing the reservation, webhook
      signature and gateway checks), then every test row removed and the store state
      setting restored
- [x] Owner review and merge into `master` via pull request #4 (merge commit `049f057`,
      code 4.1–4.7)
- [x] Review fixes found while documenting the API (staff refund key length, address 404
      envelope, JSON errors without an `Accept` header, cart MRP, coupon code case, fake
      webhook in production, verify message for late payments), with regression tests in
      `ApiEdgeCasesTest`, plus all Phase 4 documentation — branch
      `feature/ecommerce-phase-4-wrapup`
- [x] Owner merged `feature/ecommerce-phase-4-wrapup` (pull request #5, merge commit `a18b7f8`)

Not in Phase 4 (by plan or recorded as known issues): the `/banners` endpoint and coupon
admin screens (K30, Phase 5); order, payment and refund admin screens (K33, Phase 5); GST
tax invoices (Phase 5); Razorpay test-mode run with real test keys (K31); partial returns,
split shipments and cash refunds (K29).

## Phase 5 — Admin sales operations and dashboard  `[x] complete and merged 2026-12-07`

Branch: `feature/ecommerce-phase-5`, from `master` after the Phase 4 wrap-up merge.
Rules in decisions D8 (invoices, owner) and A20 (admin sales operations).

- [x] 5.1 Orders admin: list with search and filters (Livewire), order page with items,
      GST totals, payments, refunds, shipment, history; status changes, cancel, return
      and partial refunds through the same form requests and services as the staff API;
      Phase 5 permissions (`shoppers.view`, `coupons.*`, `banners.*`, `reports.view`,
      additive grant `500001`); settings `store.address`, `invoice.prefix`,
      `tax.shipping_sac_code` (`500002`); `shop.timezone` — `6bc0770`
- [x] 5.2 Shoppers admin, read only: list with order counts, shopper page with addresses
      and orders — `3d3c310`
- [x] 5.3 Coupon admin screens (create, edit, deactivate; a used coupon cannot be deleted)
      — resolves K30 — `466683e`
- [x] 5.4 Banners: table `banners`, admin screens with image upload and date window,
      public `GET /api/v1/banners`, `banners` in `GET /api/v1/home` — `46eecd2`
- [x] 5.5 GST invoices (D8): `invoices` and `invoice_sequences`, number
      `INV-2627-000001` per financial year, issued in the same transaction as the move to
      Shipped, printable invoice for staff and a signed 30-minute link for shoppers,
      invoice endpoints in both APIs, `invoice_number` on orders,
      `invoices:issue-missing` — `91ad69e`
- [x] 5.6 Commerce dashboard cards (orders and sales today, to fulfil, awaiting payment,
      failed refunds) and the sales and GST report (`/reports/sales`, daily CSV, GST
      invoice register CSV, `GET /api/v1/admin/reports/sales`) — `98ec0c3`
- [x] 5.7 CRM web retirement switch (D1): `CRM_WEB_ENABLED` and `CRM_API_ENABLED`, `crm`
      middleware, CRM navigation and dashboard numbers hidden when off,
      `crm:backup` / `crm:restore`, rollback documented in `NEXT_STEPS.md` — `27abdde`
- [x] 5.8 Business rule refusals are no longer written to the error log — resolves K34 —
      `66af49f`
- [x] 5.9 Top products in the sales report; the invoice endpoints keep their "no invoice
      yet" 404 message; role tests updated to the Phase 5 grants; Phase 5 documentation (D8,
      A20, K35–K40, API, schema, architecture) — this commit
- [x] Tests: order admin (web), shoppers, coupons, banners, invoices (numbering,
      idempotency, shipping line, signed link, both APIs), report (India days, refunds,
      GST by rate, CSV, permissions), CRM switch on and off with backup and restore,
      business rule logging (main suite 287 → 330); MySQL suite 12 → 13
      (issuing an invoice waits for the sequence row lock, writes nothing on timeout,
      then numbers continue without a gap; Phase 5 tables)
- [x] Migrations applied to the local dev database `dummy`; smoke-tested over HTTP on
      `dummy.test` (34 checks: banners, checkout, shipping issues the invoice, invoice
      endpoints and signed link, report, dashboard, every new admin screen and CSV,
      `crm:backup`), then every test row removed; CRM data unchanged (2 users, 26 customers,
      38 projects)
- [x] Owner review and merge into `master` via pull request #6 (merge commit `ec86f62`);
      330 tests pass on the merged `master`
- [ ] Owner switches the CRM web portal off in production (`NEXT_STEPS.md`, after
      `crm:backup`)

Moved out of Phase 5 (not built, nothing marked done): product reviews (Phase 6, with the
storefront that shows them); dashboard charts (the report has a by-day table); an activity
log screen (`activity.view` exists, no screen yet); discounts other than coupons (sale
prices are the variant `price` against `mrp`). Featured products already exist (Phase 2
`is_featured`, Phase 4 `featured` filter).

Out of scope (decision D9, owner): credit notes. They are not on the roadmap for any phase
and are not built unless the owner asks. Refunds, cancellations and their payment and
refund records stay as built in Phase 4.

## Phase 6 — Storefront website  `[x] complete and merged 2026-12-08`

Branch: `feature/ecommerce-phase-6`, from `master` after the Phase 5 merge. Owner decisions
D10 (storefront at the root, admin under `/admin`) and D11 (reviews); A21 (review rules).
Every page calls the same services and resources as the shopper API (`API_DOCUMENTATION.md`
Part 3).

- [x] 6.0 Decisions D10 and D11 recorded (`19c2ea9`)
- [x] 6.1 Admin portal under `/admin` (`ac5f8c4`): module `routes/web.php` mounted under
      `/admin` with route names unchanged; catalog screens without `catalog/`; `/admin`
      entry; 301 redirects from old admin bookmarks; signed invoice link moved to
      `shop.invoices.signed`; `AdminRoutesTest` checks `auth:web` on every admin route
- [x] 6.2 Storefront layout and shopper sign-in on guard `customer` (`48eeb13`): `/login`,
      `/register`, `/forgot-password`, `/reset-password`, `/logout`; `ShopperAuthService`
      shared with the API; `StorefrontCart` (guest cart in the session, merged on sign-in);
      signing out of the shop keeps a staff session
- [x] 6.3 Catalog pages (`ba1be9d`): home (banners, categories, featured, new arrivals),
      `/products` with search, filters, sorting and paging, `/categories/{slug}`,
      `/products/{slug}` with variant picker, canonical link, Open Graph and schema.org
      Product JSON-LD; header category menu
- [x] 6.4 Cart and wishlist pages (`5654130`): `/cart` with quantity, remove and problem
      messages; add to cart from the product page; `/wishlist`
- [x] 6.5 Checkout (`7ed1fc5`): address choice or new address, billing address, delivery
      method, coupon, payment method, server quote with GST split; idempotent place order;
      cash on delivery confirmation; online payment page with Razorpay Checkout and
      server-side verification
- [x] 6.6 Account pages (`969599b`): overview, profile, password change, address book,
      order history, order page with timeline, cancel (refund if paid), invoice download
- [x] 6.7 Product reviews (`4511a1a`, D11, A21): `product_reviews` table, one review per
      delivered product, staff approval, product page section and form, rating on product
      cards and in the API (`rating`), schema.org `aggregateRating`, customer API (list,
      eligibility, submit), admin moderation at `/admin/reviews`, `reviews.view` and
      `reviews.moderate` granted additively (migration `600002`)
- [x] 6.8 Documentation (architecture, API Part 3, schema, decisions, known issues K41–K44,
      README), full suite 406 passed, MySQL suite 13 passed
- [x] 6.8 Dev database migrated (`600001`, `600002`) and the flow checked in the browser on
      `dummy.test`: register, add to cart, checkout with an inter-state address (IGST), cash
      on delivery, admin ships and delivers, review form appears only after delivery,
      review waits for approval, admin approves and rejects with a note, rating on cards,
      API and JSON-LD, invoice download. Fixed on the way: storefront text fields had no
      visible border, and account and payment pages showed UTC times instead of
      `shop.timezone` (test added); new `SessionCoexistenceTest` (staff sign-in keeps the
      shopper signed in). Every row the check added was removed afterwards
- [x] Owner review and merge into `master` via pull request #7 (merge commit `d576216`);
      406 tests pass on the merged `master`

Not built in Phase 6: a sitemap and robots rules (K41); review editing, photos and
moderation mail (K42); Livewire-driven partial page updates (K43, pages are full-page
forms); the app's native screens (Phase 7).

## Phase 7 — Customer mobile app

- [x] 7.0 Audit of the staff app, CRM and NativePHP 4.6.1 core; decisions D12 (approved)
      and D13 (pending) recorded (2026-12-08)
- [x] 7.1 Tag `staff-mobile-app-final` (`d576216`, pushed); staff app removed: Mobile module,
      `/mobile/*` screens and views, mobile layout, parked native home, `mobile.auth`
      alias, shell redirect from `/` (K44), `POST /api/v1/admin/profile/fcm-token`
      (2026-12-08)
- [x] 7.2 CRM retired (D12): Customer and Project modules, CRM Livewire tables and views,
      sidebar group, dashboard CRM figures (web and staff API), `crm` switch,
      project notification, factories, demo seeding; permissions deleted by migration
      `700001`; tables and rows kept; `CrmArchiveService` moved to Shared (2026-12-08)
- [x] D13 answered by the owner: WebView app; shopper token encrypted in app-private
      storage as the D5 alternative (2026-12-08)
- [x] 7.3 Customer app (WebView, D13), module `app/Modules/MobileApp`, screens under `/app`:
      onboarding, sign-in, registration, password reset, home, categories, listing with
      search and filters, product with variants and reviews, cart (guest and shopper),
      wishlist, addresses, checkout (Razorpay and cash on delivery, idempotency key),
      payment, confirmation, orders with tracking, cancel and invoice, profile and password;
      bottom tab navigation (2026-12-08)
- [x] Every screen uses the shopper API through `ShopApi`; no pricing, stock, tax, coupon
      or payment rule in the app (2026-12-08)
- [x] Encrypted `TokenStore` (shopper token, guest cart token); 401 signs out (2026-12-08)
- [x] Offline: last copy of each screen shown with a notice, personal copies encrypted and
      dropped on sign-out; clear message when the shop cannot be reached (K48) (2026-12-08)
- [x] Deep links and web addresses inside the app open `/app` screens (`RouteIntoApp`);
      `.env.example` starts at `/app` and documents `NATIVEPHP_DEEPLINK_HOST` / `PATHS`
      (2026-12-08)
- [x] Shopper order API: `shipment` (carrier, tracking) added to the order detail (2026-12-08)
- [x] Bundle exclusions: build machine's `storage/app/private` and `storage/app/public`
      (2026-12-08). Admin modules still bundled (K2: needs a device-only module list)
- [x] Written evaluation of the secure storage, push and biometrics plugins (D5) (2026-12-08)
- [x] Tests: `tests/Feature/MobileApp` (16 tests against real API answers), bundle
      exclusion test; browser check of onboarding, home, listing, product and guest cart in
      a `native:jump`-style server (2026-12-08)
- [x] Admin "Shoppers" renamed to "Customers", pages at `/admin/customers`, old addresses
      redirect (owner request, D14) (2026-12-08)
- [x] Demo catalogue for development: `DemoCatalogSeeder` (51 invented products, 170
      variants, placeholder images, opening stock; refuses production) (owner request, D15)
      (2026-12-08)
- [x] `php artisan catalog:demo-photos`: Pixabay photos for the demo products (needs
      `PIXABAY_API_KEY`) (D15) (2026-12-08). Not yet run locally: waiting for the owner's key
- [ ] 7.4 Android device check with `php artisan native:run android` (owner's terminal, K45)
- [ ] Owner review and merge into `master`

## Phase 8 — Production readiness

- [ ] Release gate: API tokens stored in secure storage on the device (D5)
- [ ] Revoke pre-Phase-1 tokens (K1); remove the default admin seed (K17)
- [ ] Restrict trusted proxies (K4); security review; query optimization
- [ ] Queue workers, logging, monitoring, backups
- [ ] Deployment; mobile release builds (`APP_ENV=production`) and store publishing
