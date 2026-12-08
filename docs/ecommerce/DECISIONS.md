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

> Code retirement superseded by **D12** (2026-12-08): the CRM code is now removed, not
> switched off. The data rules below (tables and rows kept, backup first) still apply.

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
  (the `nativephp/mobile-secure-storage` plugin or an owner-approved alternative). The
  owner approved the alternative on 2026-12-08 (D13): the token encrypted with the
  Keystore/Keychain-held `APP_KEY` in app-private storage.
- Phase 7 includes a written evaluation of the secure storage, Firebase push and biometrics
  plugins (cost, NativePHP v4 compatibility, effort), for the owner's licensing decision.
- Code that would use these plugins is written so the app still works when they are absent.

**Plugin evaluation (Phase 7.3, 2026-12-08).** Read from `vendor/nativephp/mobile` 4.6.1
and its bundled documentation index; prices and licence terms are on the NativePHP plugin
marketplace (`plugins.nativephp.com`) and were not checked here.

| Plugin | What core has | What the plugin would add | Effort to adopt | Recommendation |
| --- | --- | --- | --- | --- |
| Secure storage (`nativephp/mobile-secure-storage`) | PHP class `SecureStorage` (`set`, `get`, `read`, `delete`) calling `SecureStorage.*` bridge functions; no Android or iOS code behind them, so calls return false or null | Small values in the Keystore/Keychain directly | Small: swap the file in `TokenStore` for `SecureStorage::set/get`, keep the file as fallback | Not needed for release: D13 approved the encrypted file (key in Keystore/Keychain) as the alternative |
| Push notifications (Firebase) | PHP class `PushNotifications` (`getToken`, permission check, badge) and the `TokenGenerated` event; no native code | FCM tokens on the phone; needs `google-services.json` / `GoogleService-Info.plist` (never committed) and a server-side sender | Medium: a shopper device-token endpoint and table, sending order-status notifications from the server, a Firebase project | Worth buying when order notifications on the phone are wanted; until then order updates go by email |
| Biometrics | PHP class `Biometrics::prompt()` and `Biometric\Completed` event; no native code | Fingerprint or face check | Small: a lock screen before showing the account | Optional; buy later if the owner wants an app lock |

None of the three is installed; the app does not call them.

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

### A16. Order lifecycle — Approved 2026-12-07 (Phase 4)

- **Statuses** (`OrderStatus`): `pending_payment` (online orders until paid), `confirmed`
  (cash on delivery orders start here; online orders after capture), `processing`,
  `packed`, `shipped`, `out_for_delivery`, `delivered`, and the final statuses `cancelled`,
  `payment_failed` and `returned`. Payment status (`pending`, `paid`, `failed`,
  `partially_refunded`, `refunded`, `voided`) and fulfilment status (`unfulfilled`,
  `packed`, `shipped`, `delivered`, `returned`, `cancelled`) are kept separately (A7).
- **Who moves what.** The payment service moves `pending_payment` to `confirmed` (capture)
  or `payment_failed` (window expired). Staff follow `OrderStatus::staffTransitions()`:
  forward steps may be skipped (confirmed → shipped is allowed), never reversed. Every
  change writes `order_status_histories` with the actor (`shopper`, `staff`, `system`,
  `gateway`) and the staff user. All changes go through `OrderLifecycleService` or
  `PaymentService`, which lock the order row first.
- **Cancellation.** Shoppers may cancel until the order is packed (`pending_payment`,
  `confirmed`, `processing`); staff until it ships. Cancelling an unpaid online order
  releases its reservation; cancelling a later order puts the sold stock back with a
  `cancellation` movement. The coupon use is released. A pending payment becomes `voided`;
  captured online payments are refunded in full at once. A payment that arrives after the
  cancellation is refunded automatically (A17).
- **Returns.** Staff mark a shipped, out-for-delivery or delivered order `returned`. By
  default the goods go back into stock (`return` movement) and captured online payments are
  refunded in full; staff can switch off either (`restock: false`, `refund: false`).
  Refunding needs `refunds.create`. Cash already collected is refunded outside the system
  (K29). Partial returns of some lines are not supported yet.
- **Cash on delivery** is recorded as paid when staff mark the order delivered: a `payments`
  row with gateway `cod`, method `cash`, status `captured`.
- **Shipments.** One `shipments` row per order (carrier, tracking number and URL, shipped
  and delivered times), written when the order is marked shipped or delivered. Split
  shipments are not supported.
- **Order numbers.** `PREFIX-YYMMDD-XXXXXX` with six random characters from an alphabet
  without look-alikes (`shop.order_number_prefix`, default `ORD`). Random, not
  sequential, so numbers do not reveal sales volume. GST invoice numbers will be a separate
  sequential series (Phase 5, D6).
- **Permissions** (D7, migration `2026_12_07_400005`): `orders.view`, `orders.update`,
  `orders.cancel`, `refunds.create`, and `shipping_methods.view/create/update/delete`.
  Order managers get the order and refund permissions and `shipping_methods.view`;
  support gets `orders.view`. Shipping charges are a pricing decision, so only admins
  edit shipping methods.
- **Shopper notifications.** Order confirmed (cash on delivery placed, or online payment
  captured), shipped, delivered, cancelled and returned: mail and database, queued, sent
  after commit.

### A17. Payments — Approved 2026-12-07 (Phase 4)

Refines D3 and A6.

- **Drivers.** `PaymentGateway` contract with `razorpay` and `fake`, chosen by
  `SHOP_PAYMENT_GATEWAY` (`config/shop.php`). The fake driver moves no money, signs like
  Razorpay with fake secrets, and refuses to run when `APP_ENV=production`. Cash on
  delivery is not a gateway driver: the order's `payment_method` is `cod` and the cash is
  recorded on delivery (A16). The API shows the shopper `online` or `cod`; the order
  stores the gateway name, and a payment is always handled by the driver recorded on it.
- **Intent.** `POST /payments/intent` creates a gateway order on the server for the order's
  grand total in paise (Razorpay's minimum is ₹1, so online orders below ₹1 are refused at
  checkout) and reuses an open attempt for the same amount.
- **Verify.** `POST /payments/verify` checks the checkout signature on the server, then
  reads the payment from the gateway. The status and amount the gateway reports decide;
  a captured amount or currency that differs from the order is logged as critical and does
  not confirm the order.
- **Webhooks** are the source of truth. `POST /payments/webhook/{gateway}` checks the
  HMAC signature over the raw body, stores the event in `payment_webhook_events` (unique by
  gateway and event id; Razorpay's `x-razorpay-event-id`, or a hash of the body), answers
  at once and processes it in the queued `ProcessPaymentWebhook` job (8 tries with
  back-off). Events may arrive in any order and more than once: a failure never undoes a
  capture, and a capture confirms the order only once (the reservation is released and the
  stock sold).
- **Orphan payments.** A payment captured for an order that was already cancelled, expired
  or paid is refunded in full automatically, with idempotency key `auto-{payment uuid}`, so
  a redelivered webhook retries a failed refund but never refunds twice.
- **Expiry.** `orders:expire-unpaid` runs every five minutes. For each online order past
  `shop.payment_window_minutes` (default 30) it first asks the gateway for the order's
  payments (a missed webhook still confirms the order), then releases the stock and the
  coupon and marks the order `payment_failed`. If the gateway cannot be reached the order
  waits for the next run.
- **Refunds** go through `RefundService` and the payment's own gateway, always with an
  idempotency key (Razorpay `X-Refund-Idempotency`): `auto-…` for orphan payments,
  `cancel-…` and `return-…` per payment, and for staff refunds `staff-` plus a hash of the
  order and the `Idempotency-Key` header (64 characters at most). A refund may be partial;
  the sum never exceeds the captured amount.
  Refund webhooks update the refund status. The order's `refunded_total` and payment
  status are recomputed after each refund.
- **Keys** come from `.env` only: `RAZORPAY_KEY_ID`, `RAZORPAY_KEY_SECRET`,
  `RAZORPAY_WEBHOOK_SECRET`. Tests use the fake driver and `Http::fake()`; no test reaches
  Razorpay.

### A18. Checkout pricing and GST — Approved 2026-12-07 (Phase 4)

Refines D6.

- **Server prices only.** `PricingService` prices the cart from the live catalog for every
  quote and again, under lock, when the order is placed. Services work in integer paise;
  the API shows two-decimal strings.
- **Place of supply** is the shipping address state. Same state as the store
  (`store.state_code`) → CGST and SGST at half the rate each; otherwise IGST. Checkout is
  refused until the store state is set.
- **Prices include GST** when `tax.prices_include_gst` is on (default, A12): the tax is
  taken out of the line amount and the line total stays as shown. CGST and SGST are always
  equal; rounding goes into the taxable value.
- **Coupons** discount the goods subtotal only, never shipping, never below zero, and are
  spread across the lines by largest remainder before GST is worked out, so each line's tax
  is on what the shopper pays. Rules: active, within dates, minimum subtotal, maximum
  discount, total and per-customer usage limits, checked under a lock on the coupon row
  when the order is placed. A cancelled or expired order gives its use back.
- **Shipping.** `shipping_methods` charges are entered without GST. When
  `tax.shipping_gst_rate` is set, GST at that rate is added on top, split by the same place
  of supply rule; when it is empty, shipping is not taxed. A free-shipping threshold
  compares against the goods subtotal after discount.
- **Cash on delivery** needs `payments.cod_enabled`, a shipping method that allows it,
  and an order total within `payments.cod_max_order_value` when that is set.
- **Idempotency.** `POST /checkout` needs an `Idempotency-Key` header (8–100 characters).
  The same key with the same body returns the first order; with a different body it is
  refused. If the stock rows stay locked too long, checkout answers 422 "try again" and
  saves nothing, so the same key can be sent again.

### A19. Carts — Approved 2026-12-07 (Phase 4)

- A cart stores variants and quantities only, never prices, and never reserves stock (A7).
  Reads price it from the live catalog and flag problems per line (unavailable, out of
  stock, not enough stock, over the per-line cap `shop.max_quantity_per_line`).
- Guests get a random cart token, returned once and sent back in `X-Cart-Token`. Only its
  SHA-256 hash is stored. Guest carts expire `shop.guest_cart_days` (default 30) after their
  last change and are pruned daily (`model:prune`).
- On login or registration with a guest token, the guest cart merges into the shopper's
  cart (quantities added, capped) and is deleted.
- A staff token cannot use the cart (403); an invalid bearer token is refused rather than
  treated as a guest.

### D8. GST invoice numbering and timing — Approved 2026-12-07 (owner, Phase 5)

**Owner direction:** invoice numbers look like `INV-2627-000001`: a prefix, the financial
year, and a six-digit counter that starts again every 1 April. The invoice is issued when
the order ships.

**Implementation approach:**
- Format `{prefix}-{YYYY}-{NNNNNN}`. `YYYY` is the Indian financial year (April to March)
  as two two-digit years: `2627` is 1 April 2026 to 31 March 2027. The year is worked out
  in the store's time zone (`shop.timezone`, default `Asia/Kolkata`), so an invoice issued
  at 00:30 on 1 April India time belongs to the new year.
- The prefix is the setting `invoice.prefix` (default `INV`, 1 to 4 capital letters or
  digits), so numbers stay within GST's 16-character limit. Changing the prefix does not
  restart the counter; the counter belongs to the financial year.
- Numbers are unique and consecutive with no gaps: `invoice_sequences` holds the last
  number per year and is locked (`SELECT … FOR UPDATE`) while a number is taken, inside the
  same transaction that marks the order shipped. If shipping fails, neither the invoice
  nor the number is kept.
- One invoice per order (`invoices.order_id` is unique). It is never edited: it stores the
  seller (legal name, GSTIN, address, state) and the buyer (name, GSTIN, billing and
  shipping addresses) as they were, plus the GST totals. Lines come from the order items,
  which are immutable snapshots, and a shipping line (SAC from `tax.shipping_sac_code`).
- If the store GSTIN is not set, the invoice is still issued and shows a warning.
- Staff open a printable page from the order; shoppers get it from the API with a link
  that works for 30 minutes without signing in. Saving as PDF is done by the browser.
- Credit notes are out of scope (D9).

### A20. Admin sales operations — Approved 2026-12-07 (Phase 5)

- **Permissions** (D7: one constant pair and one grant migration, `500001`): `shoppers.view`
  for order-manager and support; `coupons.*` and `banners.*` for marketing; `reports.view`
  only for admin and super-admin, because the reports show revenue and GST totals.
- **One implementation for web and API.** The admin order screens and the staff API use the
  same form requests (`UpdateOrderStatusRequest`, `CancelOrderRequest`,
  `ReturnOrderRequest`, `RefundOrderRequest`), the same list query (`OrderSearch`) and the
  same services. A refund from the admin form carries a key generated when the page was
  drawn, so a double submit refunds once.
- **Dates.** Stored in UTC. Admin screens, invoices and reports show and group dates in
  `shop.timezone`. Coupon and banner dates are typed in that zone.
- **Reports.** Sales are orders placed in the period that were not cancelled, did not fail
  and are not waiting for payment (`grand_total`, so GST and shipping included). Refunds
  count on the day they were processed. GST figures come from invoices issued in the
  period. Periods are whole days, at most 366. CSV cells that could start a spreadsheet
  formula are prefixed with `'`.
- **Coupons** that any order used cannot be deleted, only deactivated, so orders and reports
  keep their coupon. **Banners** link to an `https://` address or a path inside the store;
  the public list shows active banners inside their dates, lowest position first, at most
  10, and is also part of `GET /home`.
- **CRM web retirement (refines D1).** Middleware `crm:web` / `crm:api` answers 404 when
  `crm.web_enabled` / `crm.api_enabled` is off; the CRM sidebar group, dashboard widgets and
  Livewire tables follow the web switch. The backup is `php artisan crm:backup <folder>`
  (a JSON file with `customers`, `projects`, and the CRM rows of `activity_log` and
  `notifications`; the folder must be outside the application) and the restore is
  `php artisan crm:restore <file>`, which inserts missing rows only.
- **Logging.** `BusinessRuleViolation` is not reported (K34 fixed); gateway and refund
  failures are still logged where they happen.

### A21. Product reviews — Approved 2026-12-08 (Phase 6.7, implements D11)

- **Permissions** (D7: one constant pair `REVIEW_PERMISSIONS` / `REVIEW_ROLE_PERMISSIONS`
  and one grant migration, `600002`): `reviews.view` and `reviews.moderate` for marketing,
  `reviews.view` for support so they can answer shoppers. Admin and super-admin get both
  through the all-permissions rule (A10).
- **Eligibility.** A shopper can review a product once (unique `product_id` +
  `shopper_account_id`) and only with an order containing it in status `delivered`. A
  returned or cancelled order does not count. The review keeps the delivered order item.
- **Moderation.** New reviews are `pending`. Staff can approve a rejected review or reject a
  published one; each action records who did it, when, and an optional internal note that
  shoppers never see. Shoppers cannot edit or delete a review; support handles requests.
- **Display.** Only approved reviews are listed, counted and averaged (one decimal). The
  reviewer is shown as first name and last initial. A product with approved reviews gets
  schema.org `aggregateRating`; product summaries in the API carry
  `rating: {average, count}`.

### D9. Credit notes are out of scope — Approved 2026-12-07 (owner)

**Owner direction:** credit notes are removed from scope. Do not implement them, and do not
add credit-note tables, models, migrations, APIs or admin screens, in this or any later
phase, unless the owner explicitly asks for them. Keep normal payment refunds and order
cancellation, and keep proper payment and refund records.

**What this means for the code (no change needed; this is how it works today):**
- An invoice (D8) is final once issued. Cancelling an order before it ships issues no
  invoice; returning or refunding an order after it ships leaves the invoice unchanged.
- Refunds and cancellations keep working as built in Phase 4 (A16, A17): full refunds on
  cancellation, partial refunds by staff, returns with optional restock and refund.
- The payment and refund record is:
  - `payments`: every gateway payment attempt with amount, status, method, error, the raw
    gateway response and capture time;
  - `refunds`: every refund with amount, reason, status, its own idempotency key, the
    gateway refund id, the staff member who asked for it, error, raw response and the time
    it was processed;
  - `orders.refunded_total` and `orders.payment_status` (`partially_refunded`,
    `refunded`), kept in step by `RefundService` under a row lock;
  - `order_status_histories` for cancellations and returns, with the actor and note;
  - `payment_webhook_events`, the ledger of every gateway webhook received.
  No code deletes `payments` or `refunds` rows, and an order that has them cannot be
  deleted (the foreign keys restrict it).
- The sales report counts refunds on the day they were processed; the GST figures come
  from invoices issued in the period and are not reduced by later returns (K35).
- Any GST adjustment for a return after shipping is the accountant's work outside the
  system.

### D10. Storefront at the site root, admin under `/admin` — Approved 2026-12-07 (owner)

**Owner direction:** the customer storefront takes the root of the domain and the existing
admin portal moves under `/admin`, in the same Laravel application and deployment.

| Area | URL |
| --- | --- |
| Storefront home | `/` |
| Product listing and search | `/products` |
| Product page | `/products/{slug}` (SEO-friendly slug) |
| Customer account | `/account` |
| Cart | `/cart` |
| Checkout | `/checkout` |
| Admin portal | `/admin` (modules `/admin/products`, `/admin/orders`, ...) |
| Customer API | `/api/v1` (staff API stays at `/api/v1/admin`) |

Requirements from the owner: separate customer and admin authentication guards; every
admin route protected by authentication and permissions; no admin functionality reachable
by customer accounts; existing admin functionality preserved through the move; storefront
routes must not conflict with admin or API routes; SEO-friendly product URLs.

**Implementation approach:**
- Each module's `routes/web.php` is the **admin** web route file. `ModuleServiceProvider`
  mounts it under `/admin` (URL prefix only: route names stay the same, so every
  `route('orders.index')` keeps working). A module's new `routes/storefront.php` is the
  **customer** web route file, mounted at the root with route names `shop.*`.
- Admin pages keep `auth:web` (staff guard, `users` provider) plus policies and
  permissions. Storefront account pages use `auth:customer` (`shopper_accounts`). A
  shopper session never satisfies `auth:web`, and staff get no storefront account.
- Catalog admin screens drop their `catalog/` URL segment (`/admin/products`,
  `/admin/categories`, ...) as in the owner's URL list; their route names keep the
  `catalog.` prefix.
- Staff sign in at `/admin/login`; shoppers at `/login`. Guests are sent to the login page
  of the area they asked for.
- Old admin bookmarks (`/dashboard`, `/orders/...`, `/catalog/...` and the other admin
  paths that the storefront does not use) answer a permanent redirect to the `/admin` path.
- Product pages are `/products/{slug}`, with a canonical link, a meta description and
  schema.org `Product` data. Hidden products answer 404.
- The staff mobile screens stay at `/mobile/*` until Phase 7 (D4).

### D11. Product reviews: verified purchasers, staff approval — Approved 2026-12-07 (owner)

**Owner direction:** only shoppers who bought the product can review it, and a review is
published only after staff approve it.

**Implementation approach:**
- A shopper may review a product once, and only if they have an order containing it that
  was delivered. The review links to that order item.
- New reviews are `pending`. Staff with the new review permissions approve or reject them in
  the admin; only `approved` reviews are shown on the storefront, in the API and in the
  product's average rating.
- Permissions follow D7 (a constant pair and one grant migration).

### D12. Retire the staff mobile app and the CRM code — Approved 2026-12-08 (owner)

**Owner direction (Phase 7 brief):** replace the old staff mobile app with the NativePHP
customer shopping app: remove the staff mobile screens, `/mobile/*` routes, their
navigation and UI components and the staff-mobile-only API pieces. Retire the CRM
Customers and Projects modules: remove their controllers, services, routes, API
endpoints, permissions and navigation, after auditing shared code. Keep the CRM tables
and historical records; drop no tables and delete no data. Keep the shared
authentication, staff management, roles, permissions, settings, notifications and common
infrastructure, the e-commerce customer API under `/api/v1`, the admin portal and the
storefront. The owner also approved deleting `app/Livewire/CustomersTable.php` and
`ProjectsTable.php` (UsersTable and NotificationBell stay) and allowed `native:run` on
Android.

**Implementation approach:**
- The Git tag `staff-mobile-app-final` (commit `d576216`, pushed) keeps the last version
  with the staff app and the CRM modules (D4).
- Staff app: the Mobile module, `app/Livewire/Mobile`, `resources/views/mobile`, the
  mobile layout, the parked native home screen, the `mobile.auth` middleware alias, the
  `/mobile` guest redirect and the shell redirect from `/` (K44) are removed. The staff
  API endpoint `POST /api/v1/admin/profile/fcm-token` existed only for that app and is
  removed; the `users.fcm_token` column stays (additive schema rule).
- CRM: the Customer and Project modules (web, API, policies, services, repositories,
  requests, resources), the two Livewire tables and their views, the CRM sidebar group,
  the CRM part of the dashboard (web and staff API), `ProjectAssignedNotification`, the
  `crm` switch (`config/crm.php`, `EnsureCrmEnabled`), the CRM factories, the local demo
  seeding and the `User` links to projects are removed.
- Permissions `customers.*` and `projects.*` are deleted by one migration,
  `2026_12_08_700001_remove_crm_permissions` (an owner-directed exception to the additive
  rule D7; role grants of other permissions are untouched; `down()` recreates them with the
  default grants). The manager role keeps `dashboard.view` and `activity.view`; the staff
  role keeps `dashboard.view`.
- The CRM setting `projects.default_priority` is no longer seeded and its group is hidden
  from the settings screen; the row is kept. The pre-Phase 6 bookmark redirects no longer
  cover `/customers` and `/projects`.
- Data: tables `customers` and `projects`, their rows, their `activity_log` rows and any
  CRM `notifications` rows stay. `crm:backup` and `crm:restore` keep working without the
  CRM models (query builder), so the data can still be archived or put back. Old
  activity-log rows keep their class names; the activity feed shows only the class base
  name, so it does not load the removed classes. `CrmArchiveService` moved to
  `App\Modules\Shared\Services`.

### D15. Demo products are generated, not scraped — Approved 2026-12-08 (owner)

**Owner request:** fill the portal with product data scraped from Amazon and Flipkart.
Not done: both sites' terms forbid automated scraping, they block bots, and their photos
and descriptions belong to their sellers. The owner chose a generated demo catalogue.

**Implementation approach:** `database/seeders/DemoCatalogSeeder.php` builds the
catalogue through the catalog, image and stock services, so demo data follows the same
rules as admin input. Names, brands and descriptions are invented; images are generated
placeholders. SKUs start with `DEMO-`; a second run adds nothing; it refuses to run in
production. The HSN codes it adds carry example GST rates stored as data (D6), and an
existing HSN code is reused unchanged. Real catalogue data comes from the store's own
products (admin, or a future CSV import if the owner asks for one).

**Photos (owner choice, same day):** `php artisan catalog:demo-photos` replaces the
placeholders with free Pixabay photos (free to use, including commercially; Pixabay
content licence). The owner first chose Pexels, which had paused new API keys. Pixabay's
API terms ask for images to be downloaded rather than hotlinked, which fits storing them
on the catalogue disk. It needs the owner's free `PIXABAY_API_KEY` (sent as a query
parameter, so connection errors are reported without the request address), searches with
fixed terms per product, downloads only from `pixabay.com` and `cdn.pixabay.com` (each
redirect checked), checks each file is a JPEG or PNG within
`catalog.image_max_kb`, stores it through `ProductImageService`, and records photographer
credits in `storage/app/private/demo-catalog-photos.json`. Stock photos show the kind of
product, not the exact demo item.

### D14. Staff screens call shoppers "customers" — Approved 2026-12-08 (owner)

**Owner direction:** rename the admin's Shoppers screen to Customers.

**Implementation approach:** admin wording says "customer" (sidebar, page titles, order
screens, help texts, the role form's permission group). The list and detail pages moved to
`/admin/customers`; `/admin/shoppers` and the old `/shoppers` bookmarks answer 301. Route
names (`shoppers.*`), the permission `shoppers.view`, the `ShopperAccount` model, the
`shopper_accounts` table and the API keep "shopper" (D2): renaming the permission would
clash with the retired CRM `customers.*` permissions that migration `700001` restores on
rollback (D12). The CRM `customers` table is unrelated and stays (D12).

### D13. Customer app screens and token storage — Approved 2026-12-08 (owner)

Found in Phase 7 (read from `vendor/nativephp/mobile` 4.6.1):
- Core cannot draw native buttons, text inputs, toggles, lists or text on the phone: the
  renderers come from the separate `nativephp/native-ui` plugin, which is not installed
  and whose licence is unknown. Core's `SecureStorage`, `Network` and `Browser` calls
  return null or false because their native functions are not in core.
- The device's Laravel `APP_KEY` is generated on the phone and kept in the Android
  Keystore / iOS Keychain.

Options put to the owner:
1. **Screens:** (a) a WebView app: mobile screens rendered by the Laravel inside the app
   and shown in the WebView (the mode the staff app ran in), data from `/api/v1`, works
   with core only; or (b) native screens with the `nativephp/native-ui` plugin, after the
   owner checks its licence and installs it.
2. **Token storage:** (a) keep the shopper token only in app-private storage, encrypted
   with the Keystore/Keychain-held `APP_KEY`, as the owner-approved alternative under D5;
   or (b) the same for development, keeping the D5 release gate for the premium
   secure-storage plugin.

**Owner answer (2026-12-08):** 1(a) WebView app; 2(a) the encrypted token in app-private
storage is the owner-approved alternative under D5 (the secure-storage plugin is no longer
a release gate).

**Implementation approach:**
- Screens are Blade pages served by the Laravel copy inside the app and shown in the
  WebView. They live in the root `routes/mobile.php` under `/app` (route names `app.*`),
  which nativephp/mobile loads only on the phone, in tests, in a `native:jump` session and
  under `native:*`, so the web server never serves them. Code: `app/Modules/MobileApp` (no module route files).
- Every screen reads and writes through `MobileApp\Support\ShopApi`, an HTTP client for
  the server's shopper API `/api/v1` (`MOBILE_API_BASE_URL`). The app holds no prices,
  stock, tax, coupon or payment rules: it shows what the API returns and sends the
  shopper's choices back. Razorpay Checkout runs in the WebView and the result is verified
  by `POST /payments/verify` on the server.
- The shopper token and the guest cart token are kept by `MobileApp\Support\TokenStore`:
  one file in the app's private storage, encrypted with Laravel's encrypter, whose key
  (`APP_KEY`) the shell keeps in the Android Keystore / iOS Keychain. Tokens are never put
  in the session, logs, URLs or the page.
- On the phone, a middleware sends web addresses (deep links, the start URL) to the
  matching `/app` screen; admin and other addresses go to the app home.
- Offline: successful API reads are cached on the phone (arrays only, A14) and shown with
  an offline notice when the server cannot be reached; changes need a connection.

