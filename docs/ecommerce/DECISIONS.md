# Decisions

Status values: **Approved** (act on it), **Pending** (do not act; ask the project owner),
**Superseded** (kept for history). Add new decisions at the end with the next number.
Never change an Approved decision silently: add a new decision that supersedes it.

Each owner decision lists the owner's direction first, then the **implementation
approach** chosen by the technical lead to carry it out. The direction is binding. The
implementation approach may be refined during the phase that builds it, and any change
must be recorded here.

## Architecture decisions

### A1. Evolve the existing codebase — Approved 2026-12-07

Transform this Laravel 13 application in place. No new Laravel project, no change of
stack. Existing modules keep working until a decision retires them.

### A2. Module layout — Approved 2026-12-07

New features follow the existing `app/Modules/<Module>/` structure (see
`ARCHITECTURE.md`), not the flat folder layout suggested in the original brief, because
the project rules require following existing conventions. New modules are added to the
explicit list in `ModuleServiceProvider`.

### A3. Business logic in services and actions — Approved 2026-12-07

Admin Livewire, storefront and API controllers call the same services. Form Requests
validate, API Resources shape output, Policies authorize, Enums define statuses. No new
repository classes; existing repositories stay as they are.

### A4. Additive, dual-engine migrations — Approved 2026-12-07

Schema changes add tables and columns only, until a decision approves otherwise. Every
migration must run on MySQL and SQLite, because tests use SQLite in memory and every
phone runs `migrate --force` on its own SQLite database. Any destructive step needs a
documented backup and rollback plan approved by the owner (see D1).

### A5. Phase order: engine before storefront — Approved 2026-12-07

0 housekeeping → 1 foundation → 2 catalog → 3 inventory → 4 commerce engine and
customer API → 5 admin sales operations and dashboard → 6 storefront (can run in
parallel with 5) → 7 customer mobile app → 8 production readiness.

### A6. Payments through a gateway contract, not Cashier — Approved 2026-12-07

Order payments go through an application gateway contract with drivers. Laravel Cashier
stays installed but unused for checkout: it targets subscriptions and invoices for a
billable user and does not cover Razorpay, cash on delivery or guest checkout. Removing
Cashier needs its own decision. Driver order is set by D3.

### A7. Commerce integrity rules — Approved 2026-12-07

- Money in `decimal(12,2)` with a currency code on each order.
- Every product has at least one variant; SKU unique; stock per variant per warehouse.
- Order items and addresses are snapshots, including tax values.
- Order, payment and shipment statuses are independent, with status history.
- Checkout locks inventory rows (`FOR UPDATE`, fixed order) inside a transaction.
  Stock is reserved only while an online payment is pending, with expiry. Carts never
  reserve stock.
- Idempotency: unique gateway payment IDs, a webhook event ledger with unique event IDs,
  a checkout idempotency key.
- Prices, tax and totals are always computed on the server.

### A8. Continuity system in the repository — Approved 2026-12-07

`CLAUDE.md` and `docs/ecommerce/` are the project's memory. Every session reads them
first and updates status, next steps and changelog before ending. Nothing depends on
Claude conversation history or account memory.

## Owner decisions

### D1. Retire the CRM, preserve its data — Approved 2026-12-07

**Owner direction:** retire the existing CRM (customers and projects) from the active
application. Preserve the CRM tables and historical data. Do not delete records. Archive
the CRM modules safely. Remove CRM navigation only after the migration is verified.
Introduce a separate e-commerce shopper account system.

**Implementation approach:**
- The `customers` and `projects` tables, their rows and their activity log entries are
  never dropped, truncated or renamed. No foreign key from new tables points at them.
- Shoppers live in the new `shopper_accounts` table (D2), so there is no name clash.
- The CRM modules stay in the codebase. Retirement is done with configuration flags, not
  code deletion: `crm.web_enabled` (web pages, sidebar links, dashboard widgets) and
  `crm.api_enabled` (CRM API routes used by the staff mobile app). Both default to
  `true` until their retirement step.
- **Web retirement (end of Phase 5):** after the e-commerce admin and dashboard are live
  and verified, back up the CRM tables, then set `crm.web_enabled=false`.
- **API retirement (Phase 7):** when the customer app replaces the staff app (D4), set
  `crm.api_enabled=false`.
- **Backup before each step:** a dump of `customers`, `projects` and the CRM rows of
  `activity_log` and `notifications`, stored outside the repository, with the restore
  command written in the phase notes.
- **Rollback:** set the flag back to `true`. No data was changed, so nothing needs restoring.
- Permanent removal of CRM code or tables needs a new owner decision.

### D2. Separate shopper accounts and guard — Approved 2026-12-07

**Owner direction:** keep `users` for admin and staff. Create `shopper_accounts` for
e-commerce customers. Session authentication for the website. Sanctum tokens with
abilities and expiration for the mobile app. Enforce data ownership and strict
admin/customer separation.

**Implementation approach:**
- Model `App\Modules\Account\Models\ShopperAccount`, table `shopper_accounts`.
- Auth guard `customer` (session driver) with user provider `shopper_accounts`. Staff keep
  the `web` guard and the `users` provider.
- Password broker `shopper_accounts` with its own table `shopper_password_reset_tokens`,
  so staff and shopper resets never share rows.
- Mobile tokens: Sanctum personal access tokens issued to `ShopperAccount` with the
  `shopper` ability and an expiry. Staff tokens get the `staff` ability and an expiry.
  Route groups require the matching ability, so a shopper token is rejected on staff routes
  and the other way round.
- Shoppers get no Spatie roles. Ownership policies check that every address, cart, order
  and review belongs to the authenticated shopper.
- Staff session (`web`) and shopper session (`customer`) are separate guards; being
  logged in to one gives no access to the other.

### D3. India, INR, Razorpay and cash on delivery — Approved 2026-12-07

**Owner direction:** target the Indian market. Default currency INR (₹). First payment
gateway Razorpay; also cash on delivery. Keep the gateway architecture extensible for
Stripe later. Support GST, payment verification, refunds and webhooks.

**Implementation approach:**
- Store settings: `app.currency` becomes `INR`; prices display as ₹ with Indian number
  formatting. Existing environments are updated by a settings migration that changes the
  value only if it is still the old default `USD`.
- Gateway drivers in build order: `fake` (tests), `razorpay`, `cod`. `stripe` comes later
  through the same contract and the already-installed `stripe/stripe-php`.
- Razorpay flow: create a Razorpay order on the server for the exact payable amount (in
  paise), verify the checkout signature on the server, and treat the webhook as the source
  of truth for final status. Webhooks are verified with the webhook secret and deduplicated
  by event ID. Refunds go through the Razorpay refunds API. Verify every API detail against
  Razorpay's current documentation when Phase 4 starts.
- Cash on delivery: the order is confirmed without an online payment; the payment record
  is settled when delivery is marked complete. Cash on delivery can be limited by settings
  (for example a maximum order value).
- Keys come from `.env` (`RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`,
  `RAZORPAY_WEBHOOK_SECRET`), never from code, and are removed from the mobile bundle.

### D4. Replace the staff mobile app with a customer app — Approved 2026-12-07

**Owner direction:** replace the staff mobile app with a customer shopping app. Preserve
the existing implementation in Git. Retire the staff screens from the active mobile app.
Build the customer app with NativePHP Mobile on the shared backend and customer APIs.
Keep staff and customer authentication completely separate.

**Implementation approach:**
- The staff app keeps working until the customer app is ready (Phase 7).
- Phase 1 adds the staff API under `/api/v1/admin/*` (same controllers, `staff` ability)
  and points the staff app's API client at it. The old unprefixed staff routes are removed
  in Phase 4, when the customer API needs paths such as `/api/v1/profile`.
- Phase 7: create the Git tag `staff-mobile-app-final` on the last commit that contains
  the staff screens, then remove the `/mobile/*` staff routes, views and Livewire mobile
  components from the active app, and build the customer app in their place.

### D5. Defer the NativePHP premium plugins — Approved 2026-12-07

**Owner direction:** do not buy the premium license yet. Build the core shopping
experience first. Evaluate secure storage, push notification and biometric plugins.
Secure token storage must exist before production release. Push and biometrics can follow
in a later milestone once licensing is approved.

**Implementation approach:**
- Until secure storage is available, the customer app keeps its API token inside the
  on-device Laravel session, which lives in the app's private storage. This is acceptable
  for development and testing only.
- **Release gate:** Phase 8 cannot publish the app until tokens are held in secure storage
  (the `nativephp/mobile-secure-storage` plugin or an owner-approved alternative).
- Phase 7 includes a written evaluation of the secure storage, Firebase push and biometrics
  plugins (cost, NativePHP v4 compatibility, effort), for the owner's licensing decision.
- Code that would use these plugins is written so the app still works when they are absent.

### D6. One warehouse, GST, flat-rate shipping — Approved 2026-12-07

**Owner direction:** start with one default warehouse, with a schema that supports many.
GST-based tax: CGST and SGST for intra-state supply, IGST for inter-state supply.
Configurable GST rates and HSN codes. Configurable flat-rate shipping first, extensible to
courier APIs. Do not hardcode tax rates or shipping charges.

**Implementation approach:**
- Inventory is keyed by variant and warehouse from day one; a single row in `warehouses`
  is marked default.
- `hsn_codes` table holds each HSN/SAC code with its GST rate. Each product references
  an HSN code. Rates are edited in the admin, never in code.
- Store settings: seller GSTIN, seller state and GST state code, and whether catalogue
  prices include GST.
- Tax service: if the shipping address state equals the seller state, split GST into CGST
  and SGST at half the rate each; otherwise apply IGST at the full rate. Tax is computed
  per order line and stored on the order item (taxable value, rate, CGST, SGST, IGST).
- Addresses carry the Indian state and its GST state code, plus an optional buyer GSTIN.
- Shipping methods are rows in `shipping_methods` (flat rate, optional free-shipping
  threshold), edited in the admin. Shipping charges are taxed by the same service when a
  GST rate for shipping is configured. A `ShippingProvider` contract leaves room for
  courier integrations later.
- GST tax invoices with sequential numbering are planned for Phase 5. Confirm the
  numbering format with the owner's accountant before building it.

### D7. Later phases only add role permissions — Approved 2026-12-07

**Owner direction:** when later phases give new permissions to the built-in roles, only add
them; do not reset roles to the seeder list (answer to K19).

**Implementation approach:**
- `RolePermissionSeeder::grant()` only calls `givePermissionTo()`; nothing is ever revoked.
  Permissions an admin added to or removed from a role in the roles screen are kept.
- Each phase adds a pair of constants to the seeder (`<PHASE>_PERMISSIONS` and
  `<PHASE>_ROLE_PERMISSIONS`), includes the pair in `run()` for fresh installs, and adds one
  migration that calls `grant()` with only that pair. Super-admin and admin get every new
  permission. Phase 2 example: migration `2026_12_07_200005_grant_catalog_permissions`.
- Consequence: a permission an admin removed from a seeded role comes back only if a later
  phase grants that same permission again, which phases do not do.


## Implementation decisions made during the phases

### A9. One audience middleware instead of plain Sanctum abilities — Approved 2026-12-07 (Phase 1)

API route groups use `audience:staff` or `audience:shopper`
(`App\Modules\Shared\Http\Middleware\EnsureTokenAudience`). It checks both the account
model (`User` or `ShopperAccount`) and the token ability. Sanctum's own `abilities`
middleware checks only the ability, so a token minted with a wrong or wildcard ability
could cross audiences. Tokens issued before Phase 1 (ability `*`) still pass for their own
model, so installed staff apps keep working.

### A10. Super-admin is an all-permissions role, not a `Gate::before` bypass — Approved 2026-12-07 (Phase 1)

A `Gate::before` bypass would also skip existing policy rules (no self-deletion, protected
roles cannot be edited). Instead super-admin holds every permission, and only a
super-admin can grant super-admin or edit and delete super-admin users. The first
super-admin is granted with `php artisan staff:grant-super-admin {email}`.

### A11. Route file convention for APIs — Approved 2026-12-07 (Phase 1)

- `app/Modules/<Module>/routes/api.php` is the **staff** API. `ModuleServiceProvider`
  mounts it under `/api/v1/admin` (route names `api.admin.*`) and, until Phase 4, also at
  the legacy `/api/v1` (route names `api.*`). Files must not add their own `api/v1` prefix.
- `app/Modules/<Module>/routes/customer-api.php` is the **shopper** API, mounted under
  `/api/v1` with route names `api.shop.*`.
- Staff web routes name their guard explicitly: `auth:web`, `guest:web`.

### A12. Settings defaults for the India launch — Approved 2026-12-07 (Phase 1)

- `tax.prices_include_gst` defaults to on, because Indian retail prices (MRP) are quoted
  inclusive of all taxes.
- `tax.shipping_gst_rate` defaults to empty: no GST is added to shipping until the owner's
  accountant confirms the treatment of shipping charges.
- `payments.cod_max_order_value` empty means no limit.
- Seller state is stored once as `store.state_code`; the state name comes from
  `config/india.php`.

### A13. Catalog rules — Approved 2026-12-07 (Phase 2)

- **HSN codes:** editing HSN codes and GST rates needs `hsn_codes.*`, held by super-admin
  and admin only. Product managers can view them and assign them to products, because a GST
  rate is a tax decision. A code has 2, 4, 6 or 8 digits (`config('india.hsn_pattern')`);
  the rate is any value from 0 to 100 with two decimals, so no slab is written in code (D6).
  New products must use an active code; a product keeps its code if the code is
  deactivated later. A code used by any product, including deleted ones, cannot be deleted.
- **Products:** created as a draft together with their first variant. Status changes only
  through publish, unpublish and archive (`products.publish`). Publishing needs an active
  variant with a price above zero, an active category and an active HSN code. The first
  publication date is kept when a product is republished. Products are soft deleted.
- **Variants:** price is required and positive, MRP is optional and not lower than the
  price, both `decimal(12,2)`. SKUs are stored upper case and unique across all variants,
  including deleted ones. A variant has at most one value per attribute; all variants of a
  product use the same attributes; no two variants share a combination. A product keeps at
  least one variant, and a published product keeps at least one active variant. Variants are
  soft deleted so later orders can still refer to them.
- **Categories:** a tree through `parent_id`; a category cannot move under itself or a
  descendant; a category with subcategories or products cannot be deleted (soft delete).
- **Brands and attributes:** a brand used by any product cannot be deleted (deactivate it);
  an attribute value used by any variant, including deleted ones, cannot be deleted.
- **Images:** stored on `config('catalog.image_disk')` (default `public`) under
  `catalog/products/{product uuid}` and `catalog/brands`; JPG, PNG or WebP up to
  `config('catalog.image_max_kb')` (4 MB). The lowest position is the main image. An image
  may belong to one variant of the same product.
- **Rule errors:** services throw `CatalogRuleViolation`; web requests get an error toast,
  JSON requests a 422 envelope. The same services will serve the Phase 4 API.

### A14. Never cache objects — Approved 2026-12-07 (Phase 2)

`config/cache.php` sets `serializable_classes` to `false`, so the database and file cache
stores do not rebuild objects: a cached object comes back as `__PHP_Incomplete_Class`.
Cache only arrays and scalars, and wrap them (`collect(...)`) after reading. The test suite
uses the array store, which does not serialize, so a test that covers a cached value must
set `cache.stores.array.serialize` to `true` (see `SettingsCacheTest`).

### A15. Inventory rules — Approved 2026-12-07 (Phase 3)

- **One way to change stock.** Only `StockService` writes `inventories.on_hand` and
  `reserved`. Each change runs in a transaction, locks the inventory row with
  `SELECT … FOR UPDATE`, and writes one `stock_movements` row with the signed change and the
  quantities after it. The ledger is append-only: the model refuses update and delete, and
  mistakes are fixed with a correcting adjustment.
- **Limits.** `on_hand` never goes below zero and never below `reserved`. Available stock
  is `on_hand - reserved`; it is what checkout may sell (Phase 4).
- **Adjustments.** Staff add or remove stock with a required reason (received, damaged,
  lost, correction, other; "other" needs a note), or record a physical stock count that sets
  `on_hand` and stores the difference. A count that matches writes nothing.
- **Rows.** An inventory row is created at zero the first time a variant's stock changes;
  no row means zero. Deleted variants and variants of deleted products cannot change stock.
- **Thresholds and alerts.** Each variant may have its own low-stock threshold; otherwise
  the store setting `inventory.low_stock_threshold` (default 5, editable under Settings)
  applies. When available stock falls from above the threshold to the threshold or below, a
  `LowStockNotification` (database, and mail when `notifications.email_enabled`) goes to
  every active user holding `inventory.adjust`, after the transaction commits. One alert per
  crossing: stock has to rise above the threshold again before the next alert.
- **Permissions.** `inventory.view` (stock screens, stock column on the product workspace,
  dashboard card) and `inventory.adjust` (adjustments and thresholds). Inventory managers
  get both; product managers get `inventory.view` so they see stock next to the variants
  they manage. Granted additively (D7) by migration `2026_12_07_300005`.
- **Warehouse.** Screens and service calls use the default warehouse unless a warehouse is
  passed. There is no warehouse management screen yet (K24).
- **Rule errors.** Services throw `InventoryRuleViolation`, which shares
  `App\Modules\Shared\Exceptions\BusinessRuleViolation` with `CatalogRuleViolation`: error
  toast with the form input kept on the web, 422 envelope for JSON.
