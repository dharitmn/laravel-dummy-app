# Decisions

Status values: **Approved** (act on it), **Pending** (do not act; ask the project owner),
**Superseded** (kept for history). Add new decisions at the end with the next number.
Never change an Approved decision silently: add a new decision that supersedes it.

## Approved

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
phone runs `migrate --force` on its own SQLite database.

### A5. Phase order: engine before storefront — Approved 2026-12-07

0 housekeeping → 1 foundation → 2 catalog → 3 inventory → 4 commerce engine and
customer API → 5 admin sales operations and dashboard → 6 storefront (can run in
parallel with 5) → 7 customer mobile app → 8 production readiness. The storefront and
mobile app call the engine's services, and the dashboard needs orders, so they come later.

### A6. Payments through a gateway contract, not Cashier — Approved 2026-12-07

Order payments go through an application gateway contract with drivers (Stripe,
Razorpay, cash on delivery, and a fake driver for tests). Laravel Cashier stays installed
but unused for checkout: it targets subscriptions and invoices for a billable user and
does not cover Razorpay, cash on delivery or guest checkout. Removing Cashier needs its
own decision.

### A7. Commerce integrity rules — Approved 2026-12-07

- Money in `decimal(12,2)` with a currency code on each order.
- Every product has at least one variant; SKU unique; stock per variant per warehouse.
- Order items and addresses are snapshots.
- Order, payment and shipment statuses are independent, with status history.
- Checkout locks inventory rows (`FOR UPDATE`, fixed order) inside a transaction.
  Stock is reserved only while an online payment is pending, with expiry. Carts never
  reserve stock.
- Idempotency: unique gateway payment IDs, a webhook event ledger with unique event IDs,
  a checkout idempotency key.
- Prices and totals are always computed on the server.

### A8. Continuity system in the repository — Approved 2026-12-07

`CLAUDE.md` and `docs/ecommerce/` are the project's memory. Every session reads them
first and updates status, next steps and changelog before ending. Nothing depends on
Claude conversation history or account memory.

## Pending — awaiting project owner confirmation

Do not implement anything that depends on these until they are marked Approved.

### D1. Fate of the CRM `customers` and `projects` modules — Pending

The existing `customers` table holds CRM leads, not shoppers, and `projects` depends on it.
- Recommendation: keep both untouched during the transformation, then retire them after
  launch through a documented freeze, export and archive migration.
- Alternative: keep them permanently under a "CRM" menu.
- Consequence for D2: the shopper table cannot be named `customers` while the CRM table
  exists, unless the CRM table is renamed first.

### D2. Shopper identity — Pending

- Recommendation: a separate authenticatable model and a dedicated `customer`/shopper
  guard (session for the storefront, abilities-scoped Sanctum tokens for the app). Staff
  stay in `users`. Shoppers then cannot reach staff code paths by construction.
- Alternative: shoppers in `users` with a `customer` role.

### D3. Market, currency and first payment gateway — Pending

Settings say `USD` and `.env` has Stripe keys, while the brief asks for Razorpay and cash
on delivery, which suggests India and INR. Needed: the store currency, the launch
market(s), and which gateway is built first. Not needed until Phase 4.

### D4. Current staff mobile app — Pending

- Recommendation: retire the staff app in favour of the customer shopping app, and move
  the staff API under `/api/v1/admin/*` when the customer API is introduced.
- Alternative: maintain two separate mobile apps.

### D5. NativePHP premium plugins — Pending

Push notifications (Firebase), biometric login, geolocation and secure token storage need
paid plugins from plugins.nativephp.com. Needed: whether to buy them (individually or via
the Ultra subscription) before Phase 7.

### D6. Warehouses, tax and shipping model — Pending

- Recommendation: one default warehouse at launch (schema supports more); a configurable
  tax model (rate per product or tax class, prices inclusive or exclusive per setting)
  that can express GST; flat-rate and free-over-threshold shipping methods first, carrier
  APIs later.
- Needed: confirmation, and the tax rules for the launch market.
