# Database schema

Part 1 describes tables that **exist** (from `database/migrations`). Part 2 is the
**proposed** e-commerce schema, shaped by the approved decisions in `DECISIONS.md`;
none of it is built yet. Update this file in the same commit as any migration.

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

Seeded keys today: `app.name`, `app.timezone` (UTC), `app.currency` (USD),
`notifications.email_enabled`, `notifications.push_enabled`, `projects.default_priority`.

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
- `database/seeders/RolePermissionSeeder.php` defines permissions for `dashboard`, `users`,
  `roles`, `customers`, `projects`, `settings`, `activity` and the roles admin, manager, staff.

## Part 2 — Proposed e-commerce schema (not built)

The phase that creates each group is shown in brackets. Column lists show the important
columns and constraints; every table also has `id` and timestamps.

### Settings to add [Phase 1]

New keys in the existing `settings` table, editable in the admin (D3, D6):

| Key | Example | Purpose |
| --- | --- | --- |
| `app.currency` | `INR` | changed from `USD` only if still the old default |
| `store.legal_name` | | seller name on invoices |
| `store.gstin` | 15-character GSTIN | seller GST registration |
| `store.state` / `store.state_code` | Gujarat / `24` | seller state for CGST+SGST vs IGST |
| `tax.prices_include_gst` | true or false | whether catalogue prices include GST |
| `tax.shipping_gst_rate` | `18.00` | GST rate for shipping charges, if charged |
| `payments.cod_enabled`, `payments.cod_max_order_value` | | cash on delivery rules |

### Shopper accounts [Phase 1] (D2)

| Table | Key columns and constraints |
| --- | --- |
| shopper_accounts | uuid unique, name, email unique, phone nullable indexed, password, email_verified_at, is_active, last_login_at, remember_token, soft deletes |
| shopper_password_reset_tokens | email primary, token, created_at (separate from staff resets) |
| shopper_addresses [Phase 4] | shopper_account_id FK, label, recipient_name, phone, line1, line2, landmark, city, state, state_code (GST state code), postal_code, country default `IN`, gstin nullable, is_default_shipping, is_default_billing, soft deletes |

### Catalog [Phase 2]

| Table | Key columns and constraints |
| --- | --- |
| hsn_codes | code unique (HSN or SAC), description, gst_rate decimal(5,2), is_active (D6) |
| categories | parent_id self FK nullable, name, slug unique, position, is_active, soft deletes |
| brands | name, slug unique, logo_path, is_active |
| products | uuid unique, category_id, brand_id nullable, hsn_code_id FK, name, slug unique, description, status (draft, published, archived), is_featured, published_at, soft deletes |
| product_images | product_id, variant_id nullable, path, alt, position |
| attributes | name, slug unique (for example size, colour) |
| attribute_values | attribute_id, value, slug; unique (attribute_id, slug) |
| product_variants | uuid unique, product_id, sku unique, price decimal(12,2), mrp decimal(12,2) nullable, weight_grams, is_active, soft deletes. Every product has at least one variant |
| variant_attribute_values | variant_id, attribute_value_id; unique pair |

### Inventory [Phase 3] (D6)

| Table | Key columns and constraints |
| --- | --- |
| warehouses | name, code unique, state_code, is_default (exactly one default), is_active |
| inventories | variant_id, warehouse_id, on_hand int, reserved int, low_stock_threshold; unique (variant_id, warehouse_id) |
| stock_movements | variant_id, warehouse_id, quantity signed, type (adjustment, sale, return, reservation, release, cancellation), reference morph, user_id nullable, note, created_at. Append-only ledger |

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
