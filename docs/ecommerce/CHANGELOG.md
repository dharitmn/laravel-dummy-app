# Development changelog

One entry per development session, newest first. Record what changed, the commits, the
test result, and anything left unfinished. Product release notes live in the root
`CHANGELOG.md`.

## 2026-12-08 — Demo catalogue seeder (branch `feature/ecommerce-phase-7`)

- Owner asked to fill the portal with products scraped from Amazon and Flipkart. Declined:
  their terms forbid scraping and the photos and descriptions belong to their sellers.
  The owner chose a generated demo catalogue instead (D15).
- `database/seeders/DemoCatalogSeeder.php`: 18 categories (6 top level), 9 invented
  brands, 16 HSN codes with example GST rates, attributes Size, Colour, Weight, Volume and
  Capacity, 51 products with 170 variants, one generated placeholder PNG per product,
  opening stock through `StockService::adjust` (some variants low or sold out), all
  published through `ProductService`. SKUs start with `DEMO-`; a second run skips
  existing products; existing HSN codes are reused unchanged; refuses in production.
- Run on the local database: 51 products added.
- Owner then asked for real photos; chose free Pexels photos, but Pexels has paused new
  API keys, so the owner switched to Pixabay. `php artisan catalog:demo-photos`
  (`database/seeders/Support/DemoCatalogPhotos.php`, config `services.pixabay.key` from
  `PIXABAY_API_KEY`) replaces each placeholder with one photo (stored before the old image
  is deleted), downloads only from `pixabay.com` and `cdn.pixabay.com` (redirects checked
  too), stops on a refused key or rate limit, never prints the key, checks the file,
  records credits in
  `storage/app/private/demo-catalog-photos.json`, skips products done earlier unless
  `--force`, refuses in production. Not run locally yet: needs the owner's key.
- Tests: `DemoCatalogSeederTest` (4) and `DemoCatalogPhotosTest` (10, faked HTTP).
  Main suite 429 passed.

## 2026-12-08 — Admin "Shoppers" renamed to "Customers" (branch `feature/ecommerce-phase-7`)

- Owner request, recorded as D14. Admin wording now says customer: sidebar, list and
  detail pages, order list and order page, coupon, category, product, inventory, brand,
  shipping and review texts and messages, role form group label.
- The pages moved from `/admin/shoppers` to `/admin/customers` (route names unchanged);
  `/admin/shoppers...` and `/shoppers...` answer 301 to the new address.
- Kept: route names `shoppers.*`, permission `shoppers.view`, model, table and API names.
- Tests: `ShopperAdminWebTest` uses the new address and checks the redirects;
  `CrmRetirementTest` now expects `/admin/customers` to be the customer list. Main suite
  415 passed.

## 2026-12-08 — Phase 7.3: customer app (WebView) on the shopper API (branch `feature/ecommerce-phase-7`)

- **D13 answered by the owner:** WebView app; the shopper token is kept encrypted in
  app-private storage (key in the Keystore/Keychain), the approved alternative under D5.
- **Module `app/Modules/MobileApp`:** `ShopApi` (HTTP client for `/api/v1`, bearer and
  guest cart tokens, 401 signs out, connection failures and 5xx become `ShopUnreachable`),
  `ApiResult`, `TokenStore` (one encrypted file, 0600), `OfflineCache` (last copy of each
  screen, personal copies encrypted per account and dropped on sign-out), `RequireShopper`
  and `RouteIntoApp` middleware (the latter global, active only inside the native shell),
  controllers Auth, Catalog, Cart, Checkout and Account.
- **Screens** (`resources/views/app`, `x-app-shell`): onboarding, sign-in, registration,
  password reset, home, categories, listing with search and filters, product with variants
  and reviews, cart, wishlist, checkout with server quote and idempotency key, Razorpay
  payment and server verification, confirmation, account, profile and password, address
  book, orders with tracking, cancel and invoice, offline page.
- **API:** the shopper order detail now includes `shipment` (carrier, tracking number and
  link, shipped and delivered times); additive.
- **Bundle:** `storage/app/private` and `storage/app/public` excluded from the app bundle.
  `.env.example`: `NATIVEPHP_START_URL=/app`, `NATIVEPHP_DEEPLINK_HOST`, `NATIVEPHP_DEEPLINK_PATHS`.
- **Tests:** `tests/Feature/MobileApp/CustomerAppTest` (16 tests): screens rendered from
  real API answers, token encrypted on disk and absent from the session, refused sign-in,
  sign-in redirect and return, 401 sign-out, guest cart token, checkout sends only the
  choices with an `Idempotency-Key`, online payment verified by the server, offline copies
  and the offline page, sign-out drops personal copies, order tracking and cancel refusal,
  address then back to checkout, deep-link mapping on and off the phone, unreadable
  credentials file. Bundle exclusion assertion added. Main suite 414 passed; MySQL
  suite 13 passed.
- **Browser check** in a `native:jump`-style server (`JUMP_BRIDGE_PORT`, port 8123) against
  the local API: onboarding, home, categories, listing, product, add to cart as a guest,
  cart. One tagged product (`app-smoke-bottle`), its category, stock rows, guest cart and
  activity rows were added for the check and deleted afterwards.
- Docs: D5 plugin evaluation, D13 details, ARCHITECTURE (Mobile app), API_DOCUMENTATION
  (order `shipment`, Part 4 app screens), KNOWN_ISSUES (K2, K9, K45, K46 updated; K48–K50
  added), IMPLEMENTATION_STATUS, NEXT_STEPS, README, root CHANGELOG.
- Not done: the Android device check (7.4, owner's terminal); admin modules are still in
  the bundle (K2).

## 2026-12-08 — Phase 7.0–7.2: staff app and CRM retired (branch `feature/ecommerce-phase-7`)

- **Audit.** Read the staff app, the CRM modules and every dependency on them, and
  NativePHP 4.6.1 core: most EDGE elements have no on-device renderer without the
  `nativephp/native-ui` plugin, and SecureStorage, Network and Browser do nothing in core.
  Recorded D12 (approved by the owner's Phase 7 brief) and D13 (pending: WebView or
  native screens for the customer app, and token storage).
- **Tag** `staff-mobile-app-final` on `d576216`, pushed.
- **7.1 staff app removed:** Mobile module (controllers, `mobile.auth` middleware,
  `ApiClient`, routes), `app/Livewire/Mobile`, `resources/views/mobile`, the mobile layout,
  `app/NativeComponents/Home.php` and its view, the shell redirect from `/` (K44 removed),
  `POST /api/v1/admin/profile/fcm-token`. Root `routes/mobile.php` is now an empty file
  for the customer app; `.env.example` starts the shell at `/`.
- **7.2 CRM retired:** Customer and Project modules, `CustomersTable`, `ProjectsTable` and
  their views, CRM views, sidebar group, dashboard CRM figures and deadlines (web and staff
  API), `ProjectAssignedNotification`, `EnsureCrmEnabled`, `config/crm.php`, the CRM
  factories and demo seeding, the `User` project relations, the `/customers` and
  `/projects` bookmark redirects. Migration `2026_12_08_700001` deletes the `customers.*`
  and `projects.*` permissions (D12 exception to D7). `CrmArchiveService` moved to
  `Shared\Services` and matches the old class names as text; `crm:backup` and
  `crm:restore` work. The `projects` settings group is hidden. Tables and rows are kept.
- **Tests:** removed `CustomerApiTest` and `ProjectApiTest`; rewrote `CrmRetirementTest`
  (routes and endpoints gone, permissions deleted and restored by the migration, tables
  kept, backup and restore) and `DashboardVisibilityTest`; four permission and audience
  tests now use non-CRM permissions and endpoints. Main suite 398 passed; MySQL suite
  13 passed.
- Docs: D12 details, ARCHITECTURE, API_DOCUMENTATION (retired endpoints, dashboard
  response), DATABASE_SCHEMA, KNOWN_ISSUES (K2, K8, K9 updated; K44 removed; K45–K47
  added), IMPLEMENTATION_STATUS, NEXT_STEPS, root CHANGELOG.
- Not done: the customer app (blocked on D13). The local dev database has not run
  migration `700001`.

## 2026-12-08 — Phase 6 merged (branch `docs/phase-6-merged`)

- Phase 6 merged into `master` through pull request #7 (merge commit `d576216`); the merged
  `master` is identical to the branch and the full suite passes on it (406 tests).
- Docs: IMPLEMENTATION_STATUS and NEXT_STEPS record the merge; Phase 7 waits for the
  owner's go-ahead and the questions in NEXT_STEPS.

## 2026-12-08 — Phase 6: storefront website and product reviews (branch `feature/ecommerce-phase-6`)

Commits: `19c2ea9` (6.0 decisions D10, D11), `ac5f8c4` (6.1 admin under `/admin`),
`48eeb13` (6.2 layout and shopper sign-in), `ba1be9d` (6.3 catalog pages), `5654130` (6.4
cart and wishlist), `7ed1fc5` (6.5 checkout and payment), `969599b` (6.6 account pages),
`4511a1a` (6.7 reviews) and the 6.8 documentation commit.

- **Routing (D10).** Module `routes/web.php` files are mounted under `/admin` (route names
  unchanged); new `routes/storefront.php` files at the root with names `shop.*`. Old admin
  URLs answer 301. Catalog admin screens dropped `catalog/` from their paths.
- **Shopper sign-in** on guard `customer` with its own pages; `ShopperAuthService` now
  holds registration, credentials, password reset, profile and password change for the API
  and the website. Signing out of the shop keeps a staff session.
- **Catalog, cart, wishlist, checkout, payment and account pages**, each calling the API's
  services and resources. Logic that sat in API controllers was moved into shared code first:
  `ProductFilterRequest::filterRules()`, `CartService::variant()`, `WishlistItemResource`,
  `PricingService::shippingOptions()`, `PaymentService::outcomeMessage()`,
  `OrderLifecycleService::cancelledMessage()`, `InvoiceResource::downloadUrl()`,
  `UpdateProfileRequest`, `ChangePasswordRequest`.
- **Checkout safety.** The place-order form carries a server-issued idempotency key; totals
  from the browser are ignored; online payments are confirmed only by
  `PaymentService::verify()` or the webhook (A17).
- **Reviews (D11, A21).** New table `product_reviews` (migration `600001`), permissions
  `reviews.view` and `reviews.moderate` (migration `600002`, marketing both, support view).
  Review section on product pages, rating on cards and in `ProductSummaryResource`,
  customer API (`GET /products/{slug}/reviews`, `GET .../reviews/mine`,
  `POST .../reviews`), admin moderation at `/admin/reviews`.
- **SEO.** Canonical links, meta descriptions, Open Graph tags, schema.org Product JSON-LD
  with offers and `aggregateRating`; filtered listings are `noindex`. No sitemap yet (K41).
- **Tests.** New: `AdminRoutesTest`, `ShopperWebAuthTest`, `CatalogPagesTest`,
  `CartAndWishlistPagesTest`, `CheckoutPagesTest`, `AccountPagesTest`, `ProductReviewTest`,
  `SessionCoexistenceTest`. Main suite 406 passed (330 at the start of the phase); MySQL
  suite 13 passed.
- **Browser check (6.8)** on `dummy.test` after migrating the dev database: the whole
  shopper flow from registration to an approved review, and admin shipping, delivery and
  moderation. Two fixes came out of it: storefront text fields got a visible border and
  padding (no Tailwind forms plugin is installed), and the account, order and payment pages
  now show times in `shop.timezone` instead of UTC. The test rows were removed afterwards.
  The cleanup also removed a shopper account, two addresses and an unpaid online order that
  someone created on `dummy.test` in another browser during the check (they used the
  smoke-test product); recreate them if they are still needed.
- **Docs.** ARCHITECTURE (route files, storefront flow, layout), API_DOCUMENTATION (reviews,
  `rating`, Part 3 website routes), DATABASE_SCHEMA (`product_reviews`, grants), DECISIONS
  (A21), KNOWN_ISSUES (K41–K44), IMPLEMENTATION_STATUS, NEXT_STEPS, README, root CHANGELOG.

Not built in Phase 6: sitemap and robots rules (K41); review editing, photos and moderation
mail (K42); Livewire partial updates on storefront pages (K43).

## 2026-12-07 — Credit notes removed from scope (branch `docs/credit-notes-out-of-scope`)

- Phase 5 merged into `master` through pull request #6 (merge commit `ec86f62`); the full
  suite passes on the merged code (330 tests).
- Owner decision **D9**: credit notes are out of scope. No tables, models, migrations, APIs
  or screens for them, now or later, unless the owner asks. Refunds and cancellations stay
  as they are; D9 lists the payment and refund records the system keeps.
- Docs: D8 points to D9; K35 rewritten as approved behaviour; the proposed `credit_notes`
  table removed from `DATABASE_SCHEMA.md`; credit notes removed from the roadmap
  (`IMPLEMENTATION_STATUS.md`), `NEXT_STEPS.md`, `ARCHITECTURE.md`, `CLAUDE.md` and
  `API_DOCUMENTATION.md`.
- Sales report screen: the GST note no longer says "no credit notes yet".
- There is no `DEVELOPMENT_ROADMAP.md`; the roadmap is the phase checklist in
  `IMPLEMENTATION_STATUS.md`.

## 2026-12-07 — Phase 5: admin sales operations and dashboard (branch `feature/ecommerce-phase-5`)

Commits: `6bc0770` (5.1 orders admin, permissions, invoice settings), `3d3c310` (5.2
shoppers), `466683e` (5.3 coupons), `46eecd2` (5.4 banners), `91ad69e` (5.5 GST
invoices), `98ec0c3` (5.6 dashboard and report), `27abdde` (5.7 CRM switch), `66af49f`
(5.8 K34), plus the top-products and documentation commit.

- **Owner decision D8.** Invoice numbers `INV-2627-000001` (prefix setting, financial
  year, six-digit sequence per year); issued when the order ships.
- **Orders admin.** Livewire list with the API's filters (`OrderSearch`), order page with
  every action. The web screens and the staff API share the form requests in
  `Order/Http/Requests`, so rules and messages match. Failed refunds show a red notice on
  the order and a dashboard count (K32). Resolves K33.
- **Shoppers, coupons, banners.** Read-only shoppers; coupon admin where a used coupon
  cannot be deleted (resolves K30); banners table, admin screens and public API. Coupon and
  banner dates are entered in `shop.timezone` and stored in UTC.
- **Invoices.** `invoices` and `invoice_sequences`; the number is taken under a row lock
  inside the same transaction as the move to Shipped, so a failed shipment leaves no gap.
  Seller and buyer are stored as snapshots; lines are read from the order items plus a
  shipping line. Staff print view, shopper signed link (30 minutes), API endpoints,
  `invoice_number` on order resources, `invoices:issue-missing` for older orders (K39).
- **Reports.** New Report module: today's numbers for the dashboard, the sales and GST
  report by India day (sales, refunds, net, average order, top products, GST by rate and
  shipping), CSV downloads with spreadsheet-formula escaping, staff API endpoint.
- **CRM retirement switch (D1, refined in A20).** Flags, `crm` middleware (routes stay
  registered and answer 404), hidden navigation and dashboard numbers, Livewire table
  guards, `crm:backup` (JSON outside the app folder, SHA-256 printed) and `crm:restore`
  (missing rows only). The switch is left on; turning it off is the owner's step.
- **Logging.** `BusinessRuleViolation` is in `dontReport` (resolves K34).
- **Fixes during the phase.** The refund test reused the order's `Idempotency-Key` header
  (headers persist between test requests); `BannerRequest::image()` clashed with
  `Request::image()` (renamed `uploadedImage()`); `invoices:issue-missing` walks order ids
  instead of chunking a shrinking result. Found in the final full run and the smoke test:
  two role tests still expected the Phase 4 grants (failing since 5.1, now updated to the
  A20 grants), and the "no invoice yet" 404 message was replaced by the API's generic
  "Resource not found." (the invoice endpoints now answer the 404 envelope themselves,
  with assertions on the message).
- **Docs.** D8, A20, K35–K40 (K30, K33, K34 resolved, K32 updated), API documentation,
  database schema, architecture, status, next steps.
- **Tests.** Main suite 287 → 330, MySQL suite 12 → 13.
- **Dev database and smoke test.** `dummy` migrated (`500001`–`500004`). Smoke-tested over
  HTTP on `dummy.test` with a temporary admin, shopper, product and banner (34 checks):
  banners and home API, COD checkout, 404 with message before shipping, dashboard commerce
  numbers, processing → packed → shipped issuing `INV-2627-000001`, staff and shopper
  invoice endpoints, the signed invoice page (tampered signature and changed expiry
  refused), refused cancel after shipping, sales report API, staff web login and every new
  admin screen and CSV, `crm:backup` (26 customers, 38 projects) and its refusal of a
  folder inside the app. Every test row, the backup file and the changed setting were
  removed or restored afterwards (CRM data unchanged).

Not built in Phase 5 (moved, see `IMPLEMENTATION_STATUS.md`): product reviews, dashboard
charts, an activity log screen, non-coupon discounts, credit notes (later removed from
scope by D9).

## 2026-12-07 — Phase 4: commerce engine and customer API (branch `feature/ecommerce-phase-4`)

Commits: `add95fe` (4.1 account), `1986d11` (4.2 catalog API), `1657506` (4.3 cart and
wishlist), `8c66ff4` (4.4 shipping, coupons, GST, quote), `401021b` (4.5 order placement),
`bc79d61` (4.6 payments), `2aa34d5` (4.7 order lifecycle), plus the review fixes and docs
commit.

- **Account.** Profile, password change, shopper password reset with its own notification
  and `shop.password_reset_url` (K18 resolved), address book with GST state codes. The
  legacy unprefixed staff API mount was removed early (it shadowed
  `PUT /api/v1/profile/password`); staff tests moved to `/api/v1/admin`.
- **Catalog API.** Home, categories, brands, products with filters, search and detail, on
  `Product::visible()` with only active variants and active HSN codes.
- **Cart and wishlist.** Guest carts with a hashed token, merge on login and register,
  daily prune; carts never store prices or reserve stock (A19).
- **Pricing.** Shipping methods (admin screens under `/shipping-methods`, Sales sidebar
  section), coupons, `TaxService` and `PricingService`; quote endpoint (A18).
- **Orders.** Idempotent placement with cart and inventory locks; `StockService` gained
  reserve, release, sell and restock for orders. Lifecycle service, shipments, cash
  recorded on delivery, cancellation and returns with stock and refunds; staff order API
  with partial refunds; shopper cancel; notifications (A16).
- **Payments.** Gateway contract, Razorpay and fake drivers, intent, server-side verify,
  signed webhooks with a unique event ledger and a queued job, automatic refund of late or
  double payments, `orders:expire-unpaid` every five minutes, idempotent refunds (A17).
- **Permissions.** `shipping_methods.*`, `orders.view/update/cancel`, `refunds.create`,
  granted additively (D7) to order-manager and support.
- **Fixes during the phase.** A per-request memo in an injected service leaked between
  requests (Laravel reuses controller instances); a lock timeout at checkout now answers
  "try again" instead of a 500.
- **Fixes from the documentation review** (found while checking the docs against the
  code, with regression tests in `ApiEdgeCasesTest`): the staff refund key could exceed
  the 64-character column (now hashed); another shopper's address answered 404 without the
  envelope; rule errors redirected when the client sent no `Accept` header; the cart showed
  `mrp: "0.00"` instead of null; coupon codes saved in lower case could never match (now
  stored upper case); the fake webhook answered 500 in production (now 404); verify said
  "Payment not completed." for a payment that was taken after the order closed (it now
  says the payment is being refunded).
- **Mistake, recorded as K27.** Running `migrate:fresh --env=testing --database=sqlite`
  created and wiped a SQLite file `dummy` in the project root. The MySQL dev database was
  untouched (checked), and the file was deleted.
- **Tests.** Main suite 176 → 281 at 4.7, 287 with the review fixes. MySQL suite 9 → 12 (checkout waits for a locked
  inventory row; the second buyer of the last units is refused).
- **Local dev database.** Applied migrations `400001`–`400009` to `dummy`; CRM data
  unchanged. Smoke-tested over HTTP on `dummy.test` (20 checks) with a temporary shopper,
  staff account and product, then removed every row they created and restored the store
  state setting. Expected log lines: Razorpay not configured (no keys on this machine).
- **New known issues.** K27–K34. **Decisions.** A16–A19.
- **Merged.** The owner merged the branch through pull request #4 (merge commit `049f057`)
  while the last test run was going, so the review fixes and docs commit went to a
  follow-up branch, `feature/ecommerce-phase-4-wrapup`, for a second pull request.
- **Tests at the end.** Main suite 287 passed, MySQL suite 12 passed.

## 2026-12-07 — Phase 3: inventory (branch `feature/ecommerce-phase-3`)

Commits: `28c8bc7` (inventory, 3.1–3.7), plus the docs commit. Earlier in the session:
`2922a93` on the Phase 2 branch (NEXT_STEPS: the owner opens the Phase 2 pull request,
because `gh` is not installed).

- **Branching.** Phase 2 was not merged into `master` yet, and inventory needs
  `product_variants`, so `feature/ecommerce-phase-3` starts from `feature/ecommerce-phase-2`.
  Its pull request shows both phases until Phase 2 is merged.
- **Inventory module.** `warehouses` (one default, created by the migration),
  `inventories` and the append-only `stock_movements` ledger. `StockService` is the only
  writer: row lock, no negative stock, never below reserved, one ledger row per change
  (A15).
- **Screens.** Stock levels, variant stock page with adjustment (add, remove, stock count)
  and threshold forms, movement history; stock column on the product workspace; low and
  out-of-stock counts on the dashboard; Inventory sidebar section.
- **Alerts.** Queued low-stock notification to active users with `inventory.adjust`, once
  per threshold crossing and only after commit. New setting
  `inventory.low_stock_threshold` (default 5).
- **Permissions.** `inventory.view` and `inventory.adjust`; inventory-manager gets both,
  product-manager gets view (A15). Additive migration `2026_12_07_300005` (D7).
- **Shared rule errors.** `CatalogRuleViolation` now extends the new
  `Shared\Exceptions\BusinessRuleViolation`, also used by `InventoryRuleViolation`. Refused
  web forms now keep their input.
- **Tests.** Main suite 132 → 176. MySQL suite 6 → 9: row-lock wait, reading the committed
  result after the lock, unique inventory row.
- **Local dev database.** Applied the five new migrations to `dummy`; CRM data unchanged.
  Smoke-tested on `dummy.test` with a temporary account, then removed it with its test
  product, stock rows, movements, notifications and activity entries. Two alert emails went
  to the dev mail log (`MAIL_MAILER=log`), one addressed to `admin@example.com`.
- **New known issues.** K24 (no warehouse screen), K25 (deleted variants keep hidden stock),
  K26 (alerts need a queue worker).
- **Merged.** The owner merged Phase 2 through GitHub pull request #2 (merge commit
  `bbcd69c`), then this branch through pull request #3 (merge commit `86fb479`). `master`
  matches the reviewed branch; both suites pass on it.

## 2026-12-07 — Phase 2: catalog (branch `feature/ecommerce-phase-2`)

Commits: `7ab20f3` (settings cache fix), `821cc18` (catalog, 2.1–2.6), `0809830`
(dashboard CRM visibility), plus the docs commit.

- **Owner decision D7.** Later phases only add role permissions (K19 resolved). The role
  seeder's `grant()` never revokes; the Phase 2 migration grants only catalog permissions.
- **Catalog module.** Nine tables (HSN codes, categories, brands, attributes, attribute
  values, products, variants, variant attribute values, images), services with the rules in
  A13, and admin screens under `/catalog`: HSN codes and GST rates, category tree, brands
  with logos, attributes with values, products with first variant, variants, images and
  publish / unpublish / archive.
- **Permissions.** `hsn_codes.*`, `categories.*`, `brands.*`, `attributes.*`,
  `products.*` plus `products.publish`; product-manager gets all except editing HSN codes.
- **Sidebar.** Regrouped into Catalog, CRM and System sections, each shown only when the
  user can see one of its links.
- **Money display.** `App\Modules\Shared\Support\Money` formats ₹ with Indian digit
  grouping without needing intl (phones may not have it).
- **Bug found by the smoke test: settings cache (A14).** `cache.serializable_classes` is
  `false`, so the cached settings `Collection` came back as `__PHP_Incomplete_Class` on
  every request after the first with the database cache store. Now cached as an array under
  a new key. Tests missed it because the array test store does not serialize; a regression
  test now forces serialization.
- **Bug found by the smoke test: dashboard data exposure.** Commerce roles (Phase 1) could
  see CRM counts, project names and customer names on the dashboard and through the staff
  API. `DashboardService` now returns null CRM numbers for users without CRM permissions.
- **Tests.** Main suite 72 → 132. MySQL suite 3 → 6 (catalog tables, exact decimals,
  category foreign key).
- **Local dev database.** Applied the five new migrations to `dummy`; CRM data unchanged.
  Smoke-tested on `dummy.test` with a temporary product-manager account (category, product,
  publish, HSN read-only, sidebar, dashboard), then removed the test data and account.
  `npm run build` was needed for the new Tailwind classes.
- **New known issues.** K21 (SKUs and slugs of deleted rows cannot be reused), K22
  (deactivating does not unpublish; checkout must check), K23 (full-size images, needs
  `storage:link`).
- **Not done (by plan).** Public catalog API (Phase 4); no staff catalog API.
- **Merged.** Through GitHub pull request #2 (merge commit `bbcd69c`).

## 2026-12-07 — Phase 1: foundation (branch `feature/ecommerce-phase-1`)

Commits: `d7e3184` (1.1–1.2), `b7c3ce3` (1.3–1.5), `6995c3f` (1.6), `8b197ff` (1.7),
`9c341bf` (1.8), `1d9f7af` and `8eb250f` (1.9), plus the docs commit for 1.10.

- **Token audiences.** Staff tokens carry `staff` and expire after 30 days; shopper tokens
  carry `shopper` and expire after 60 days; expired tokens are pruned daily. A new
  `audience` middleware checks account model and ability together (A9).
- **Staff API moved.** Served under `/api/v1/admin`, plus the legacy `/api/v1` until
  Phase 4. The staff app's `ApiClient` uses `/admin`. API 403s use the standard envelope.
- **Shoppers.** New Account module with `shopper_accounts`, its own password reset table,
  `customer` guard and broker. Shopper API: register, login, logout, me. Staff web routes
  now name their guard (`auth:web`).
- **Roles.** super-admin (all permissions, protected, A10), product-manager,
  inventory-manager, order-manager, support, marketing. `staff:grant-super-admin` command.
- **Settings.** INR default (old USD default migrated), seller GSTIN and state, GST and
  cash-on-delivery settings with validation; `config/india.php` with GST state codes (A12).
- **Mobile bundle.** Passwords, tokens and payment keys stripped from the bundled `.env`;
  phones no longer get the default admin account (K3 resolved).
- **Tests.** Main suite 26 → 72 tests. New MySQL suite (`composer test-mysql`, 3 tests)
  with a guard that only allows `*_testing` databases (K13 resolved).
- **Local dev database.** Applied the three new migrations to `dummy`; CRM data untouched.
  Smoke-tested portal pages, staff API on both prefixes and shopper API guards on `dummy.test`.
- **New known issues.** K17 (default admin on fresh server installs), K18 (shopper reset
  not wired), K19 (role seeder resets seeded roles), K20 (artisan test exit code with a
  custom config). K1 and K2 narrowed.
- **Merged.** The owner reviewed and merged the branch into `master` through GitHub pull
  request #1 (merge commit `d187a49`).

## 2026-12-07 — Phase 0: owner decisions recorded

- Recorded owner decisions D1–D6 as Approved in `DECISIONS.md`, each with an
  implementation approach: CRM retired by flags with data preserved, `shopper_accounts`
  with a `customer` guard, India/INR with Razorpay and cash on delivery, customer app
  replacing the staff app, premium plugins deferred with secure storage as a release gate,
  one warehouse with GST (CGST/SGST/IGST) and flat-rate shipping.
- Updated `PROJECT_OVERVIEW.md`, `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`,
  `API_DOCUMENTATION.md`, `IMPLEMENTATION_STATUS.md`, `NEXT_STEPS.md`, `KNOWN_ISSUES.md`
  and `CLAUDE.md` to match.
- No application code, migrations or data were changed. Phase 1 waits for owner review.

## 2026-12-07 — Phase 0: housekeeping and continuity system

- Reviewed uncommitted work on `upgrade/nativephp-mobile-v4`.
- Committed the owner's trusted-proxies change separately (`aa28270`).
- Committed the NativePHP v4 upgrade, Telescope and dependency updates (`9bb7f63`).
- Added `CLAUDE.md` and the `docs/ecommerce/` documentation set: index, overview,
  architecture, database schema, API documentation, implementation status, decisions,
  known issues, next steps and this changelog.
- Recorded approved architecture decisions A1–A8 and pending decisions D1–D6.
- No application code, migrations or data were changed.
- Tests: 26 passed before the commits (no code changed afterwards).
- Merged `upgrade/nativephp-mobile-v4` into `master` (fast-forward) and pushed to `origin`.
- Updated `origin` to the new GitHub location `dharitmn/laravel-dummy-app`.
- Still waiting for the owner: decisions D1–D6.

## 2026-10-29 — Dependency update

- Updated Composer and npm packages within their constraints: laravel/framework 13.39,
  livewire 4.4.8, nativephp/mobile 4.6.1 (ships the robocopy timeout fix),
  nativephp/mobile-camera 1.1.0, vite 8.3.5. `composer audit` clean.

## 2026-10-19 — Device fixes after the NativePHP v4 upgrade

- WebView boot mode, start URL `/mobile/dashboard`; `/home` native route parked.
- `MOBILE_API_BASE_URL` restored because the shell overrides `APP_URL` on device.
- Laravel Telescope added for local development and guarded out of the mobile shell.
- Mobile login error shows the underlying exception when debugging.

## 2026-09-30 — NativePHP 3.3.7 to 4.5 upgrade (phases A–E)

- Required PHP `^8.4`, nativephp/mobile `^4.5` and nativephp/mobile-camera.
- Published `NativeServiceProvider`, registered the camera plugin, rebuilt the Android
  shell, added the root `routes/mobile.php`. Plan in `outputs/project-improvement-plan.md`.
