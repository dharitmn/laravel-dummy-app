# Database schema

Part 1 describes tables that **exist** (from `database/migrations`). Part 2 is the
**proposed** e-commerce schema; none of it is built yet. Update this file in the same
commit as any migration.

Rules for every migration:

- Additive changes only, unless a decision in `DECISIONS.md` approves otherwise.
- Must run on MySQL and on SQLite (tests and every phone run all migrations).
- Money uses `decimal(12, 2)`. Never float.
- Public identifiers use UUIDs; internal foreign keys use `id`.

## Part 1 — Existing tables (verified 2026-12-07)

### Domain tables

**users** — staff accounts (and today the only authenticatable model)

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

**customers** — CRM leads and accounts, not shoppers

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

**projects** — CRM projects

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

**settings** — typed key/value settings

| Column | Type | Notes |
| --- | --- | --- |
| key | string | unique, for example `app.currency` |
| value | text | nullable |
| group | string(50) | indexed |
| type | string(20) | `string`, `boolean`, ... |

Seeded keys: `app.name`, `app.timezone` (UTC), `app.currency` (USD),
`notifications.email_enabled`, `notifications.push_enabled`, `projects.default_priority`.

### Framework and package tables

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`,
`failed_jobs`, `personal_access_tokens` (Sanctum, polymorphic `tokenable`),
`notifications` (polymorphic `notifiable`), Spatie permission tables (`permissions`,
`roles`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`),
`activity_log`, `telescope_entries` and related Telescope tables.

### Relationships

- User hasMany Project as `assignedProjects` (assigned_to) and `createdProjects` (created_by).
- Customer hasMany Project; Customer belongsTo User as `creator`.
- Project belongsTo Customer, User as `assignee`, User as `creator`.
- Activity logging (`LogsActivity`) on User, Customer and Project.

### Seed data

- `database/migrations/2026_08_05_100005_seed_baseline_data.php` seeds roles, permissions,
  settings and an admin user (`admin@example.com`) so a first boot is usable. This
  migration also runs on every phone (see `KNOWN_ISSUES.md`).
- `database/seeders/RolePermissionSeeder.php` defines permissions for `dashboard`, `users`,
  `roles`, `customers`, `projects`, `settings`, `activity` and the roles admin, manager, staff.

## Part 2 — Proposed e-commerce schema (not built)

Status: architecture approved; table names and the shopper identity depend on decisions
D1 and D2 in `DECISIONS.md`. Do not create these tables until the relevant phase starts.

### Catalog (Phase 2)

| Table | Key columns and constraints |
| --- | --- |
| categories | parent_id (self FK, nullable), name, slug unique, position, is_active, soft deletes |
| brands | name, slug unique, logo_path, is_active |
| products | uuid, category_id, brand_id, name, slug unique, description, status (draft, published, archived), is_featured, published_at, soft deletes |
| product_images | product_id, variant_id nullable, path, alt, position |
| attributes | name, slug unique (for example size, colour) |
| attribute_values | attribute_id, value, slug; unique (attribute_id, slug) |
| product_variants | product_id, sku unique, price decimal, compare_at_price decimal nullable, weight, is_active, soft deletes. Every product has at least one variant |
| variant_attribute_values | variant_id, attribute_value_id; unique pair |

### Inventory (Phase 3)

| Table | Key columns and constraints |
| --- | --- |
| warehouses | name, code unique, is_default. Start with one default row |
| inventories | variant_id, warehouse_id, on_hand int, reserved int, low_stock_threshold; unique (variant_id, warehouse_id) |
| stock_movements | variant_id, warehouse_id, quantity (signed), type (adjustment, sale, return, reservation, release), reference (morph), user_id nullable, note, created_at. Append-only ledger |

### Shopper accounts (Phase 1, identity pending D1/D2)

| Table | Key columns and constraints |
| --- | --- |
| shopper accounts (name pending D1) | uuid, name, email unique, phone, password, email_verified_at, is_active, soft deletes |
| shopper addresses | account FK, label, recipient name, phone, line1, line2, city, state, postal_code, country, is_default |

### Shopping (Phase 4)

| Table | Key columns and constraints |
| --- | --- |
| carts | uuid, account FK nullable (guest carts have a token), currency, expires_at |
| cart_items | cart_id, variant_id, quantity; unique (cart_id, variant_id). No stored prices |
| wishlists | account FK unique |
| wishlist_items | wishlist_id, product_id or variant_id; unique pair |

### Orders (Phase 4)

| Table | Key columns and constraints |
| --- | --- |
| orders | uuid, number unique, account FK, status, payment_status, fulfilment_status, currency char(3), subtotal, discount_total, shipping_total, tax_total, grand_total (all decimal), coupon_code, idempotency_key unique, placed_at |
| order_items | order_id, variant_id nullable, product_name, variant_label, sku, unit_price, quantity, discount, tax, line_total (snapshot values) |
| order_addresses | order_id, type (shipping, billing), copied address fields |
| order_status_histories | order_id, from_status, to_status, user_id nullable, note, created_at |

Order lifecycle: pending_payment → confirmed → processing → packed → shipped →
out_for_delivery → delivered; also cancelled, payment_failed, returned, refunded.

### Payments and shipping (Phase 4)

| Table | Key columns and constraints |
| --- | --- |
| payments | order_id, gateway, gateway_payment_id, amount, currency, status, raw payload; unique (gateway, gateway_payment_id) |
| payment_webhook_events | gateway, event_id, type, payload, processed_at; unique (gateway, event_id). Added beyond the original brief for duplicate-webhook protection |
| refunds | payment_id, amount, reason, status, gateway_refund_id unique nullable |
| shipping_methods | name, code unique, type (flat, free_over), rate, free_over_amount, is_active |
| shipments | order_id, shipping_method_id, carrier, tracking_number, status, shipped_at, delivered_at |

### Marketing and reviews (Phase 4–5)

| Table | Key columns and constraints |
| --- | --- |
| coupons | code unique, type (percent, fixed), value, min_subtotal, max_discount, usage_limit, per_customer_limit, starts_at, ends_at, is_active |
| coupon_usages | coupon_id, account FK, order_id; index (coupon_id, account FK) |
| banners | title, image_path, link, position, starts_at, ends_at, is_active |
| product_reviews | product_id, account FK, order_item_id nullable, rating tinyint, title, body, status (pending, approved, rejected); unique (product_id, account FK) |

### Notifications

Reuse the existing `notifications` table. A separate `notification_logs` table is added
only if delivery auditing is required.
