# Database schema

Part 1 describes tables that **exist** (from `database/migrations`). Part 2 is the
**proposed** e-commerce schema for later phases, shaped by the approved decisions in
`DECISIONS.md`. Update this file in the same commit as any migration.

Rules for every migration:

- Additive changes only, unless a decision in `DECISIONS.md` approves otherwise.
- Must run on MySQL and on SQLite (tests and every phone run all migrations).
- Money uses `decimal(12, 2)`; percentages use `decimal(5, 2)`. Never float.
- Public identifiers use UUIDs; internal foreign keys use `id`.
- No new foreign key may point at the CRM tables `customers` or `projects` (D1).

## Part 1 — Existing tables (verified 2026-12-07)

### Domain tables

**users** — staff accounts (admin and staff only, per D2)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| name | string | |
| email | string | unique |
| phone | string(30) | nullable |
| avatar_path | string | nullable |
| fcm_token | string(512) | nullable, push token |
| is_active | boolean | default true, indexed |
| email_verified_at, password, remember_token | | |
| timestamps, deleted_at | | soft deletes |

**customers** — CRM leads and accounts, not shoppers. Being retired, data preserved (D1).

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| name | string | |
| email | string | nullable, indexed |
| phone | string(30) | nullable |
| company, address | string | nullable |
| city, country | string(100) | nullable |
| status | string(20) | `lead`, `active`, `inactive`; default `lead`, indexed |
| notes | text | nullable |
| created_by | FK users | nullable, null on delete |
| timestamps, deleted_at | | soft deletes; index (status, created_at) |

**projects** — CRM projects. Being retired, data preserved (D1).

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| customer_id | FK customers | cascade on delete |
| name | string | |
| description | text | nullable |
| status | string(20) | `pending`, `in_progress`, `on_hold`, `completed`, `cancelled` |
| priority | string(10) | `low`, `medium`, `high` |
| start_date, due_date | date | nullable |
| budget | decimal(12,2) | nullable |
| assigned_to, created_by | FK users | nullable, null on delete |
| timestamps, deleted_at | | indexes (customer_id, status), (assigned_to, status) |

Because `projects.customer_id` cascades on delete, a hard delete of a CRM customer would
remove its projects. CRM rows are therefore never hard-deleted (D1).

**settings** — typed key/value settings

| Column | Type | Notes |
| --- | --- | --- |
| key | string | unique, for example `app.currency` |
| value | text | nullable |
| group | string(50) | indexed |
| type | string(20) | `string`, `boolean`, ... |

Seeded keys (`database/seeders/SettingsSeeder.php`, defaults applied to existing
databases by migration `2026_12_07_100003`):

| Key | Type | Default | Purpose |
| --- | --- | --- | --- |
| `app.name`, `app.timezone` | string | app name, `UTC` | |
| `app.currency` | string | `INR` | switched from the old `USD` default (D3) |
| `notifications.email_enabled`, `notifications.push_enabled` | boolean | on | |
| `projects.default_priority` | string | `medium` | CRM |
| `store.legal_name` | string | empty | seller name on invoices |
| `store.gstin` | string | empty | seller GSTIN; validated against `config('india.gstin_pattern')` |
| `store.state_code` | string | empty | seller GST state code from `config('india.gst_states')`; must match the GSTIN's first two digits |
| `tax.prices_include_gst` | boolean | on | catalogue prices include GST (A12) |
| `tax.shipping_gst_rate` | string | empty | GST % on shipping; empty means none (A12) |
| `payments.cod_enabled` | boolean | on | cash on delivery available |
| `payments.cod_max_order_value` | string | empty | empty means no limit |

**shopper_accounts** — e-commerce customers (D2). Built in Phase 1.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| name | string | |
| email | string | unique, stored lower case |
| phone | string(20) | nullable, indexed |
| email_verified_at | timestamp | nullable |
| password | string | hashed |
| is_active | boolean | default true, indexed |
| last_login_at | timestamp | nullable |
| remember_token, timestamps, deleted_at | | soft deletes |

**shopper_password_reset_tokens** — `email` primary, `token`, `created_at`. Separate from
the staff `password_reset_tokens` so staff and shopper resets never share rows.

### Catalog tables (Phase 2, migrations `2026_12_07_200001`–`200004`)

Rules for these tables are in `DECISIONS.md` A13. Models live in `app/Modules/Catalog/Models`.

**hsn_codes** — HSN/SAC codes and GST rates (D6)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| code | string(8) | unique; 2, 4, 6 or 8 digits |
| description | string | |
| gst_rate | decimal(5,2) | total GST %, 0–100 |
| is_active | boolean | default true, indexed |
| timestamps | | |

**categories** — category tree

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| parent_id | FK categories | nullable, restrict on delete; index (parent_id, position) |
| name | string | |
| slug | string | unique (including soft-deleted rows) |
| description | text | nullable |
| position | unsigned int | default 0 |
| is_active | boolean | default true, indexed; hidden categories hide their products |
| timestamps, deleted_at | | soft deletes |

**brands**

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| name | string | |
| slug | string | unique |
| logo_path | string | nullable, path on the catalog image disk |
| is_active | boolean | default true, indexed |
| timestamps | | |

**attributes** — `id`, `name`, `slug` unique, `position` (default 0), timestamps.

**attribute_values** — `id`, `attribute_id` (FK, cascade on delete), `value`, `slug`,
`position`, timestamps; unique (attribute_id, slug).

**products**

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| category_id | FK categories | required, restrict on delete |
| brand_id | FK brands | nullable, restrict on delete |
| hsn_code_id | FK hsn_codes | required, restrict on delete |
| name | string | |
| slug | string | unique (including soft-deleted rows) |
| description | text | nullable |
| status | string(20) | `draft`, `published`, `archived` (`ProductStatus`); default `draft` |
| is_featured | boolean | default false |
| published_at | timestamp | nullable; first publication, kept on republish |
| timestamps, deleted_at | | soft deletes; indexes (status, published_at), (category_id, status) |

**product_variants** — every product has at least one

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| product_id | FK products | cascade on delete |
| sku | string(64) | unique (including soft-deleted rows), stored upper case |
| price | decimal(12,2) | selling price, > 0 |
| mrp | decimal(12,2) | nullable, ≥ price |
| weight_grams | unsigned int | nullable |
| position | unsigned int | default 0; index (product_id, position) |
| is_active | boolean | default true |
| timestamps, deleted_at | | soft deletes |

**variant_attribute_values** — `id`, `variant_id` (FK product_variants, cascade on delete),
`attribute_value_id` (FK, restrict on delete); unique (variant_id, attribute_value_id). No
timestamps.

**product_images** — `id`, `product_id` (FK, cascade on delete), `variant_id` (FK
product_variants, nullable, null on delete), `path`, `alt` nullable, `position`, timestamps;
index (product_id, position). The lowest position is the main image.

Relationships: Category belongsTo parent and hasMany children and products; Product
belongsTo Category, Brand, HsnCode and hasMany ProductVariant (`variants`) and ProductImage
(`images`); ProductVariant belongsToMany AttributeValue through `variant_attribute_values`.
Activity logging (`LogsActivity`, log name `catalog`) on HsnCode, Category, Brand, Product
and ProductVariant (price changes are logged).

### Inventory tables (Phase 3, migrations `2026_12_07_300001`–`300003`)

Rules for these tables are in `DECISIONS.md` A15. Models live in
`app/Modules/Inventory/Models`. Only `StockService` changes `inventories` and writes
`stock_movements`.

**warehouses** — stock locations (D6)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| name | string | |
| code | string(20) | unique |
| state_code | string(2) | nullable, GST state code |
| is_default | boolean | default false; exactly one default (kept in code, not by an index) |
| is_active | boolean | default true; inactive warehouses refuse stock changes |
| timestamps | | |

The migration inserts "Main warehouse" (`MAIN`, default, active) when the table is empty.

**inventories** — stock of one variant in one warehouse

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| variant_id | FK product_variants | restrict on delete |
| warehouse_id | FK warehouses | restrict on delete |
| on_hand | int | default 0; never below 0 or below reserved. Signed on purpose: MySQL errors when an unsigned subtraction goes negative |
| reserved | int | default 0; held for orders awaiting online payment (Phase 4) |
| low_stock_threshold | unsigned int | nullable; null means the setting `inventory.low_stock_threshold` |
| timestamps | | unique (variant_id, warehouse_id) |

**stock_movements** — append-only ledger, one row per change

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| variant_id | FK product_variants | restrict on delete |
| warehouse_id | FK warehouses | restrict on delete |
| type | string(20) | `adjustment`, `sale`, `return`, `reservation`, `release`, `cancellation` (`StockMovementType`); Phase 3 writes `adjustment` only |
| quantity | int | signed change: to on_hand for adjustment, sale, return, cancellation; to reserved for reservation and release |
| on_hand_after, reserved_after | int | quantities after the change |
| reason | string(30) | nullable; `AdjustmentReason` for adjustments |
| note | string(500) | nullable |
| reference_type, reference_id | morph | nullable; the order or return behind the movement (Phase 4) |
| user_id | FK users | nullable, null on delete |
| created_at | timestamp | no updated_at; indexes (variant_id, warehouse_id, id), (type, created_at) |

Relationships: ProductVariant hasMany Inventory (`inventories`); Inventory and
StockMovement belongTo ProductVariant (including deleted ones) and Warehouse;
StockMovement belongsTo User and morphs to `reference`. Activity logging (log name
`inventory`) records threshold changes only; quantities are recorded in the ledger.

### Framework and package tables

`password_reset_tokens` (staff), `sessions`, `cache`, `cache_locks`, `jobs`,
`job_batches`, `failed_jobs`, `personal_access_tokens` (Sanctum, polymorphic
`tokenable`, so it serves staff and shoppers), `notifications` (polymorphic
`notifiable`), Spatie permission tables (`permissions`, `roles`, `model_has_roles`,
`model_has_permissions`, `role_has_permissions`), `activity_log`, and the Telescope tables.

### Relationships

- User hasMany Project as `assignedProjects` (assigned_to) and `createdProjects` (created_by).
- Customer hasMany Project; Customer belongsTo User as `creator`.
- Project belongsTo Customer, User as `assignee`, User as `creator`.
- Activity logging (`LogsActivity`) on User, Customer and Project.

### Seed data

- `database/migrations/2026_08_05_100005_seed_baseline_data.php` seeds roles, permissions,
  settings and an admin user (`admin@example.com`) so a first boot is usable. This
  migration also runs on every phone (see `KNOWN_ISSUES.md` K3).
  Since Phase 1 it skips the admin user when running inside the NativePHP shell.
- `database/seeders/RolePermissionSeeder.php` defines permissions for `dashboard`, `users`,
  `roles`, `customers`, `projects`, `settings`, `activity` and the staff roles
  (`App\Modules\RolePermission\Enums\StaffRole`): super-admin and admin (all permissions),
  manager, staff, and the commerce roles product-manager, inventory-manager,
  order-manager, support, marketing. Since Phase 2 it also defines the catalog
  permissions (`hsn_codes`, `categories`, `brands`, `attributes`, `products` with
  `products.publish`), granted to super-admin, admin and product-manager (HSN codes
  view-only). Since Phase 3 it defines `inventory.view` and `inventory.adjust`, granted to
  super-admin, admin, inventory-manager (both) and product-manager (view). Grants are
  additive (D7): `grant()` never revokes. Migration `2026_12_07_100002` applied the
  Phase 1 roles; `2026_12_07_200005` grants only the catalog permissions and
  `2026_12_07_300005` only the inventory permissions.
- Settings: migration `2026_12_07_300004` adds `inventory.low_stock_threshold` (integer,
  default 5) through `SettingsSeeder`, without overwriting existing values.

## Part 2 — Proposed e-commerce schema (not built yet)

The phase that creates each group is shown in brackets. Column lists show the important
columns and constraints; every table also has `id` and timestamps.

### Shopper addresses [Phase 4] (D2, D6)

| Table | Key columns and constraints |
| --- | --- |
| shopper_addresses | shopper_account_id FK, label, recipient_name, phone, line1, line2, landmark, city, state_code (GST state code from `config('india.gst_states')`), postal_code, country default `IN`, gstin nullable, is_default_shipping, is_default_billing, soft deletes |

### Catalog — built in Phase 2

See Part 1, "Catalog tables".

### Inventory — built in Phase 3

See Part 1, "Inventory tables". Phase 4 writes the `sale`, `reservation`, `release`,
`cancellation` and `return` movements with an order or return as `reference`.

### Shopping [Phase 4]

| Table | Key columns and constraints |
| --- | --- |
| carts | uuid unique, shopper_account_id nullable, guest_token unique nullable, currency, expires_at |
| cart_items | cart_id, variant_id, quantity; unique (cart_id, variant_id). No stored prices |
| wishlists | shopper_account_id unique |
| wishlist_items | wishlist_id, product_id, variant_id nullable; unique (wishlist_id, product_id, variant_id) |

### Orders [Phase 4]

| Table | Key columns and constraints |
| --- | --- |
| orders | uuid unique, number unique, shopper_account_id, status, payment_status, fulfilment_status, payment_method (razorpay, cod, ...), currency char(3), subtotal, discount_total, shipping_total, taxable_total, cgst_total, sgst_total, igst_total, tax_total, grand_total, supply_type (intra, inter), place_of_supply_state_code, coupon_code nullable, idempotency_key unique, placed_at |
| order_items | order_id, variant_id nullable, product_name, variant_label, sku, hsn_code, quantity, unit_price, discount, taxable_value, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total (all snapshots) |
| order_addresses | order_id, type (shipping, billing), copied address fields including state_code and gstin |
| order_status_histories | order_id, from_status, to_status, user_id nullable, note, created_at |
| tax_invoices [Phase 5] | order_id unique, invoice_number unique, financial_year, issued_at (numbering format to confirm) |

Order lifecycle: pending_payment → confirmed → processing → packed → shipped →
out_for_delivery → delivered; also cancelled, payment_failed, returned, refunded.
Cash on delivery orders skip pending_payment and start at confirmed.

### Payments [Phase 4] (D3)

| Table | Key columns and constraints |
| --- | --- |
| payments | order_id, gateway (razorpay, cod, stripe, fake), gateway_order_id, gateway_payment_id, amount, currency, status, method, raw payload; unique (gateway, gateway_payment_id) |
| payment_webhook_events | gateway, event_id, type, payload, processed_at; unique (gateway, event_id) |
| refunds | payment_id, amount, reason, status, gateway_refund_id unique nullable, requested_by, processed_at |

### Shipping [Phase 4] (D6)

| Table | Key columns and constraints |
| --- | --- |
| shipping_methods | name, code unique, driver (flat; courier drivers later), rate decimal, free_over_amount nullable, is_cod_available, is_active, position |
| shipments | order_id, shipping_method_id, carrier, tracking_number, tracking_url, status, shipped_at, delivered_at |

### Marketing and reviews [Phase 4–5]

| Table | Key columns and constraints |
| --- | --- |
| coupons | code unique, type (percent, fixed), value, min_subtotal, max_discount, usage_limit, per_customer_limit, starts_at, ends_at, is_active |
| coupon_usages | coupon_id, shopper_account_id, order_id; index (coupon_id, shopper_account_id) |
| banners | title, image_path, link, position, starts_at, ends_at, is_active |
| product_reviews | product_id, shopper_account_id, order_item_id nullable, rating tinyint, title, body, status (pending, approved, rejected); unique (product_id, shopper_account_id) |

### Notifications

Reuse the existing `notifications` table (polymorphic, works for `ShopperAccount`).
A separate `notification_logs` table is added only if delivery auditing is required.
