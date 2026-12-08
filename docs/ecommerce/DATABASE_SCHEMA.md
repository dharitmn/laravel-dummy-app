# Database schema

Part 1 describes tables that **exist** (from `database/migrations`). Part 2 is the
**proposed** schema for later phases (Phase 5 onwards), shaped by the approved decisions in
`DECISIONS.md`. Update this file in the same commit as any migration.

Rules for every migration:

- Additive changes only, unless a decision in `DECISIONS.md` approves otherwise.
- Must run on MySQL and on SQLite (tests and every phone run all migrations).
- Money uses `decimal(12, 2)`; percentages use `decimal(5, 2)`. Never float. Services
  that calculate money (pricing, tax, coupons, payments, refunds) work in integer paise
  and convert to two-decimal strings when they read or write these columns.
- Public identifiers use UUIDs; internal foreign keys use `id`.
- No new foreign key may point at the CRM tables `customers` or `projects` (D1).

## Part 1 — Existing tables (verified 2026-12-08, including Phase 6)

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
| fcm_token | string(512) | nullable, push token of the retired staff app; nothing writes it since Phase 7 (D12), kept |
| is_active | boolean | default true, indexed |
| email_verified_at, password, remember_token | | |
| timestamps, deleted_at | | soft deletes |

**customers** — CRM leads and accounts, not shoppers. The CRM code was removed in Phase 7
(D12); the table and its rows are kept, read only through `crm:backup` / `crm:restore`.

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

**projects** — CRM projects. Code removed in Phase 7 (D12); table and rows kept.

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
| `projects.default_priority` | string | `medium` | CRM. No longer seeded and hidden from the settings screen since Phase 7 (`SettingsService::RETIRED_GROUPS`); existing rows are kept |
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
| reserved | int | default 0; held for online orders awaiting payment (written since Phase 4) |
| low_stock_threshold | unsigned int | nullable; null means the setting `inventory.low_stock_threshold` |
| timestamps | | unique (variant_id, warehouse_id) |

**stock_movements** — append-only ledger, one row per change

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| variant_id | FK product_variants | restrict on delete |
| warehouse_id | FK warehouses | restrict on delete |
| type | string(20) | `adjustment`, `sale`, `return`, `reservation`, `release`, `cancellation` (`StockMovementType`); Phase 3 writes `adjustment`, Phase 4 the order types |
| quantity | int | signed change: to on_hand for adjustment, sale, return, cancellation; to reserved for reservation and release |
| on_hand_after, reserved_after | int | quantities after the change |
| reason | string(30) | nullable; `AdjustmentReason` for adjustments |
| note | string(500) | nullable |
| reference_type, reference_id | morph | nullable; the order behind the movement (since Phase 4) |
| user_id | FK users | nullable, null on delete |
| created_at | timestamp | no updated_at; indexes (variant_id, warehouse_id, id), (type, created_at) |

Relationships: ProductVariant hasMany Inventory (`inventories`); Inventory and
StockMovement belongTo ProductVariant (including deleted ones) and Warehouse;
StockMovement belongsTo User and morphs to `reference`. Activity logging (log name
`inventory`) records threshold changes only; quantities are recorded in the ledger.

### Commerce tables (Phase 4, migrations `2026_12_07_400001`–`400009`)

Rules for these tables are in `DECISIONS.md` A7, A16–A19, D3 and D6. Money columns are
`decimal(12,2)` and rates `decimal(5,2)`; the services compute in integer paise and
convert at the edges (`Quote::money()`, `amountPaise()`). Migration `400005` creates no
table: it grants the commerce permissions (see Seed data).

**shopper_addresses** — a shopper's address book (D2, D6). Orders copy the address, so
editing or deleting one never changes a past order.

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| shopper_account_id | FK shopper_accounts | cascade on delete |
| label | string(40) | nullable |
| recipient_name | string(120) | |
| phone | string(20) | 10-digit mobile (validated in the request) |
| line1 | string | |
| line2, landmark | string | nullable |
| city | string(100) | |
| state_code | string(2) | GST state code from `config('india.gst_states')`; decides CGST + SGST or IGST |
| postal_code | string(10) | 6-digit PIN (validated in the request) |
| country | char(2) | default `IN` |
| gstin | string(15) | nullable; must belong to `state_code` |
| is_default_shipping, is_default_billing | boolean | default false; at most one of each per shopper (kept in `AddressService`, not by an index) |
| timestamps, deleted_at | | soft deletes; index (shopper_account_id, deleted_at) |

**carts** — one per shopper, or a guest cart identified by a token (A19)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| shopper_account_id | FK shopper_accounts | nullable, unique, cascade on delete; null for guest carts |
| guest_token_hash | char(64) | nullable, unique; SHA-256 of the guest token (the token itself is never stored) |
| currency | char(3) | default `INR` |
| expires_at | timestamp | nullable, indexed; guest carts only, `shop.guest_cart_days` after the last change; pruned daily (`model:prune`) |
| timestamps | | |

**cart_items** — no prices are stored; the cart is priced from the catalog on every read

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| cart_id | FK carts | cascade on delete |
| variant_id | FK product_variants | cascade on delete |
| quantity | unsigned smallint | capped by `shop.max_quantity_per_line` in `CartService` |
| timestamps | | unique (cart_id, variant_id) |

**wishlists** — `id`, `shopper_account_id` (FK shopper_accounts, unique, cascade on
delete), timestamps. One per shopper, created on first use.

**wishlist_items**

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| wishlist_id | FK wishlists | cascade on delete |
| product_id | FK products | cascade on delete |
| variant_id | FK product_variants | nullable, cascade on delete |
| timestamps | | unique (wishlist_id, product_id, variant_id). NULL `variant_id` values are not equal in a unique index on MySQL or SQLite, so `WishlistService` also refuses duplicates |

**shipping_methods** — charges are rows edited in the admin, never code (D6)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| name | string(100) | |
| code | string(50) | unique (including soft-deleted rows); what the API and orders use |
| description | string | nullable |
| delivery_estimate | string(60) | nullable, for example "3–5 days" |
| driver | string(30) | default `flat`; key of `config('shop.shipping_drivers')` |
| rate | decimal(12,2) | default 0; charge without GST |
| free_over_amount | decimal(12,2) | nullable; free when the goods subtotal after discount reaches it |
| is_cod_available | boolean | default true |
| is_active | boolean | default true |
| position | unsigned int | default 0 |
| timestamps, deleted_at | | soft deletes, so orders can still name the method they used |

**coupons** — no admin screen yet (Phase 5)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| code | string(40) | unique; trimmed and stored upper case by the model, and lookups upper-case the input |
| description | string | nullable |
| type | string(10) | `percent` or `fixed` (`CouponType`) |
| value | decimal(12,2) | percent or rupees |
| min_subtotal | decimal(12,2) | nullable; minimum goods subtotal |
| max_discount | decimal(12,2) | nullable; cap on the discount |
| usage_limit | unsigned int | nullable; total uses |
| per_customer_limit | unsigned int | nullable; uses per shopper |
| starts_at, ends_at | timestamp | nullable |
| is_active | boolean | default true |
| timestamps | | |

**coupon_usages** — one row per order that used a coupon

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| coupon_id | FK coupons | cascade on delete |
| shopper_account_id | FK shopper_accounts | cascade on delete |
| order_id | unsigned bigint | unique; **no foreign key** (the `orders` table is created by a later migration) |
| discount | decimal(12,2) | |
| timestamps | | index (coupon_id, shopper_account_id) |

Written when the order is placed, under a lock on the coupon row; deleted when the order is
cancelled or expires unpaid, which gives the use back.

**orders** — totals are snapshots (A7); status, payment status and fulfilment status are
separate columns (A16)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| number | string(40) | unique; `PREFIX-YYMMDD-XXXXXX`, also the gateway receipt |
| shopper_account_id | FK shopper_accounts | restrict on delete |
| status | string(30) | `OrderStatus`; indexed |
| payment_status | string(30) | `PaymentStatus` |
| fulfilment_status | string(30) | `FulfilmentStatus` |
| payment_method | string(20) | gateway name (`razorpay`, `fake`) for online orders, or `cod` |
| currency | char(3) | |
| subtotal | decimal(12,2) | goods, as priced |
| discount_total, shipping_total | decimal(12,2) | default 0; shipping_total is the charge without GST |
| taxable_total | decimal(12,2) | goods and shipping |
| cgst_total, sgst_total, igst_total, tax_total | decimal(12,2) | default 0; include shipping GST |
| grand_total | decimal(12,2) | |
| refunded_total | decimal(12,2) | default 0; recomputed after each refund |
| supply_type | string(5) | `intra` or `inter` |
| place_of_supply_state_code, seller_state_code | char(2) | GST state codes at the time of the order |
| prices_include_gst | boolean | the setting at the time of the order |
| shipping_method_id | FK shipping_methods | nullable, null on delete |
| shipping_method_code | string(50) | snapshot |
| shipping_method_name | string(100) | snapshot |
| shipping_gst_rate | decimal(5,2) | default 0 |
| shipping_tax | decimal(12,2) | default 0 |
| coupon_id | FK coupons | nullable, null on delete |
| coupon_code | string(40) | nullable, snapshot |
| idempotency_key | string(100) | the checkout `Idempotency-Key` header |
| request_hash | char(64) | SHA-256 of the checkout body; a key reused with another body is refused |
| reservation_expires_at | timestamp | nullable, indexed; end of the payment window for online orders |
| placed_at | timestamp | |
| paid_at, cancelled_at | timestamp | nullable |
| cancellation_reason | string | nullable |
| timestamps | | unique (shopper_account_id, idempotency_key); index (shopper_account_id, placed_at) |

**order_items** — snapshots, including GST values

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| order_id | FK orders | cascade on delete |
| product_id | FK products | nullable, null on delete |
| variant_id | FK product_variants | nullable, null on delete |
| product_name | string | |
| variant_label | string | nullable |
| sku | string(64) | |
| hsn_code | string(8) | |
| gst_rate | decimal(5,2) | |
| quantity | unsigned int | |
| unit_price, subtotal | decimal(12,2) | subtotal = unit_price × quantity |
| discount | decimal(12,2) | default 0; this line's share of the coupon |
| taxable_value | decimal(12,2) | |
| cgst_amount, sgst_amount, igst_amount | decimal(12,2) | default 0 |
| line_total | decimal(12,2) | taxable_value + GST |
| timestamps | | |

**order_addresses** — copies of the shopper's addresses

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| order_id | FK orders | cascade on delete |
| type | string(10) | `shipping` or `billing` |
| recipient_name | string(120) | |
| phone | string(20) | |
| line1 | string | |
| line2, landmark | string | nullable |
| city | string(100) | |
| state_code | char(2) | |
| state_name | string(100) | |
| postal_code | string(10) | |
| country | char(2) | default `IN` |
| gstin | string(15) | nullable |
| timestamps | | unique (order_id, type) |

**order_status_histories** — every status change

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| order_id | FK orders | cascade on delete |
| from_status | string(30) | nullable (null for "Order placed.") |
| to_status | string(30) | equal to from_status for notes such as a failed automatic refund |
| actor | string(20) | `shopper`, `staff`, `system` or `gateway` |
| user_id | FK users | nullable, null on delete; the staff member |
| note | string | nullable |
| created_at | timestamp | nullable; no updated_at |

**payments** — one row per gateway payment attempt (A17); also the cash on delivery
record written on delivery (gateway `cod`, method `cash`)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| order_id | FK orders | restrict on delete |
| gateway | string(20) | `razorpay`, `fake` or `cod` |
| gateway_order_id | string(64) | nullable |
| gateway_payment_id | string(64) | nullable |
| amount | decimal(12,2) | |
| currency | char(3) | |
| status | string(20) | `created`, `captured`, `failed`, `partially_refunded`, `refunded`; indexed |
| method | string(30) | nullable; card, upi, cash, ... |
| error_code | string(100) | nullable; `AMOUNT_MISMATCH` when the captured amount differs |
| error_description | string | nullable |
| raw | json | nullable; last gateway payload |
| captured_at | timestamp | nullable |
| timestamps | | unique (gateway, gateway_order_id); unique (gateway, gateway_payment_id) |

**payment_webhook_events** — ledger of verified webhook deliveries

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| gateway | string(20) | |
| event_id | string(100) | Razorpay event id header, or `sha256:` + hash of the body |
| type | string(60) | for example `payment.captured` |
| payload | json | |
| processed_at | timestamp | nullable; set by `ProcessPaymentWebhook` |
| error | string | nullable |
| timestamps | | unique (gateway, event_id), so a redelivered event is processed once |

**refunds**

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| payment_id | FK payments | restrict on delete |
| order_id | FK orders | restrict on delete |
| amount | decimal(12,2) | |
| reason | string | nullable |
| status | string(20) | `pending`, `processed`, `failed`; indexed |
| idempotency_key | string(64) | unique; sent to the gateway (`auto-…`, `cancel-…`, `return-…`, `staff-…`) |
| gateway_refund_id | string(64) | nullable, unique |
| requested_by | FK users | nullable, null on delete |
| error | string | nullable |
| raw | json | nullable |
| processed_at | timestamp | nullable |
| timestamps | | |

**shipments** — one per order, written when staff mark it shipped or delivered (A16)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| order_id | FK orders | unique, cascade on delete |
| carrier | string(60) | nullable |
| tracking_number | string(100) | nullable |
| tracking_url | string | nullable |
| shipped_at, delivered_at | timestamp | nullable |
| created_by | FK users | nullable, null on delete |
| timestamps | | |

Relationships: ShopperAccount hasMany ShopperAddress (`addresses`). Cart belongsTo
ShopperAccount and hasMany CartItem; CartItem belongsTo Cart and ProductVariant. Wishlist
belongsTo ShopperAccount and hasMany WishlistItem; WishlistItem belongsTo Wishlist, Product
and ProductVariant. Coupon hasMany CouponUsage. Order belongsTo ShopperAccount (`shopper`)
and hasMany OrderItem (`items`), OrderAddress (`addresses`, plus `shippingAddress` and
`billingAddress`), OrderStatusHistory (`histories`), Payment and Refund, and hasOne
Shipment. Payment belongsTo Order and hasMany Refund; Refund belongsTo Payment, Order and
User (`requester`). Shipment belongsTo Order and User (`creator`). Stock movements for
orders (`reservation`, `release`, `sale`, `cancellation`, `return`) use the Order as
`reference`. Activity logging on ShippingMethod (log name `shipping`) and Coupon (log name
`marketing`).

### Sales admin tables (Phase 5, migrations `2026_12_07_500001`–`500004`)

`500001` grants the Phase 5 permissions and `500002` adds the invoice settings (see Seed
data). `500003` and `500004` create these tables. All three tables are new; no existing
table changed.

**banners** — home-screen banners for the storefront and the app

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique |
| title | string(120) | |
| subtitle | string | nullable |
| image_path | string | on the `catalog.image_disk` disk |
| link_url | string | nullable; an `https://` URL or a path inside the store |
| position | unsigned int | default 0; lower first |
| is_active | boolean | default true; index (`is_active`, `position`) |
| starts_at, ends_at | timestamp | nullable; live only inside the window |
| timestamps | | |

**invoice_sequences** — last invoice number per financial year (D8)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| financial_year | char(4) | unique; `2627` = 1 April 2026 to 31 March 2027 |
| last_number | unsigned int | default 0; row locked (`lockForUpdate`) while a number is taken |
| timestamps | | |

**invoices** — one GST tax invoice per order, issued when the order ships (D8)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique; public id |
| order_id | FK orders | unique, restrict on delete |
| number | string(16) | unique; `{invoice.prefix}-{financial_year}-{sequence, 6 digits}` |
| financial_year | char(4) | unique (`financial_year`, `sequence`) |
| sequence | unsigned int | |
| issued_at | timestamp | indexed; the report and register use it |
| seller | json | `legal_name`, `gstin`, `address`, `state_code`, `state_name` when issued |
| buyer | json | `name`, `email`, `gstin`, `billing_address`, `shipping_address` |
| supply_type | string(10) | `intra` or `inter` |
| place_of_supply_state_code | char(2) | |
| currency | char(3) | |
| taxable_total, cgst_total, sgst_total, igst_total, tax_total, grand_total | decimal(12,2) | copied from the order |
| timestamps | | |

Invoice lines are not stored: they are read from `order_items` and the order's shipping
totals, which never change after the order is placed. Relationships: Order hasOne Invoice
(`invoice`); Invoice belongsTo Order and uses `uuid` as its route key. Activity logging on
Banner (log name `marketing`).

### Review tables (Phase 6, migrations `2026_12_08_600001`–`600002`)

`600001` creates the table; `600002` grants the review permissions (see Seed data). Phase 6
changes no existing table: the storefront website pages use the Phase 4 tables.

**product_reviews** — one review per shopper and product, published after staff approval
(D11, A21)

| Column | Type | Notes |
| --- | --- | --- |
| id | bigint PK | |
| uuid | uuid | unique; public id and route key |
| product_id | FK products | cascade on delete |
| shopper_account_id | FK shopper_accounts | cascade on delete; unique (`product_id`, `shopper_account_id`) |
| order_item_id | FK order_items | nullable, null on delete; the delivered order line that made the shopper eligible |
| rating | unsigned tinyint | 1–5 (checked by the form request) |
| title | string(120) | nullable |
| body | text | nullable; up to 2000 characters (form request) |
| status | string(20) | `pending` (default), `approved`, `rejected` (`ReviewStatus`); index (`product_id`, `status`) and (`status`, `created_at`) |
| moderated_by | FK users | nullable, null on delete; the staff member who approved or rejected |
| moderated_at | timestamp | nullable |
| moderation_note | string | nullable; internal, never shown to shoppers |
| timestamps | | |

Relationships: Product hasMany ProductReview (`reviews`); ProductReview belongsTo Product,
ShopperAccount (`shopper`, including soft-deleted accounts), OrderItem and User
(`moderator`). Only `approved` rows are listed or counted (scope `approved`). Activity
logging on ProductReview (log name `reviews`).

### Framework and package tables

`password_reset_tokens` (staff), `sessions`, `cache`, `cache_locks`, `jobs`,
`job_batches`, `failed_jobs`, `personal_access_tokens` (Sanctum, polymorphic
`tokenable`, so it serves staff and shoppers), `notifications` (polymorphic
`notifiable`), Spatie permission tables (`permissions`, `roles`, `model_has_roles`,
`model_has_permissions`, `role_has_permissions`), `activity_log`, and the Telescope tables.

### Relationships

- The Customer and Project models and the User `assignedProjects` / `createdProjects`
  relations were removed in Phase 7 (D12). The foreign keys in the tables stay.
- Activity logging (`LogsActivity`) on User. Old CRM log rows keep `subject_type`
  `App\Modules\Customer\Models\Customer` or `...\Project\Models\Project` and log names
  `customer` / `project`.

### Seed data

- `database/migrations/2026_08_05_100005_seed_baseline_data.php` seeds roles, permissions,
  settings and an admin user (`admin@example.com`) so a first boot is usable. This
  migration also runs on every phone (see `KNOWN_ISSUES.md` K3).
  Since Phase 1 it skips the admin user when running inside the NativePHP shell.
- `database/seeders/RolePermissionSeeder.php` defines permissions for `dashboard`, `users`,
  `roles`, `settings`, `activity` (the CRM `customers.*` and `projects.*` until Phase 7) and the staff roles
  (`App\Modules\RolePermission\Enums\StaffRole`): super-admin and admin (all permissions),
  manager, staff, and the commerce roles product-manager, inventory-manager,
  order-manager, support, marketing. Since Phase 2 it also defines the catalog
  permissions (`hsn_codes`, `categories`, `brands`, `attributes`, `products` with
  `products.publish`), granted to super-admin, admin and product-manager (HSN codes
  view-only). Since Phase 3 it defines `inventory.view` and `inventory.adjust`, granted to
  super-admin, admin, inventory-manager (both) and product-manager (view). Since Phase 4
  it defines `shipping_methods.view/create/update/delete`, `orders.view`, `orders.update`,
  `orders.cancel` and `refunds.create` (`COMMERCE_PERMISSIONS`), granted to super-admin
  and admin (all), order-manager (the order and refund permissions and
  `shipping_methods.view`) and support (`orders.view`). Grants are additive (D7):
  `grant()` never revokes. Migration `2026_12_07_100002` applied the Phase 1 roles;
  `2026_12_07_200005` grants only the catalog permissions, `2026_12_07_300005` only the
  inventory permissions and `2026_12_07_400005` only the commerce permissions. Phase 5
  adds `shoppers.view`, `coupons.*`, `banners.*` and `reports.view`
  (`SALES_ADMIN_PERMISSIONS`), granted to super-admin and admin (all), order-manager and
  support (`shoppers.view`) and marketing (`coupons.*`, `banners.*`); migration
  `2026_12_07_500001` grants only these. Phase 6 adds `reviews.view` and
  `reviews.moderate` (`REVIEW_PERMISSIONS`), granted to super-admin and admin (both),
  marketing (both) and support (`reviews.view`); migration `2026_12_08_600002` grants only
  these (A21). Phase 7 migration `2026_12_08_700001` deletes the eight `customers.*` and
  `projects.*` permissions with their role and user grants (D12, an owner-directed
  exception to D7); its `down()` recreates them with the default grants.
- Settings: migration `2026_12_07_300004` adds `inventory.low_stock_threshold` (integer,
  default 5) through `SettingsSeeder`, without overwriting existing values. Phase 4 adds
  no settings; it reads `store.state_code`, `tax.*` and `payments.*` (Phase 1). Values that
  admins do not edit (payment window, guest cart days, gateway driver, order number
  prefix, shop time zone) are in `config/shop.php`. Migration `2026_12_07_500002`
  (Phase 5) adds `store.address` (empty), `invoice.prefix` (`INV`, group `invoice`) and
  `tax.shipping_sac_code` (empty) the same way.

## Part 2 — Proposed schema for later phases (not built yet)

The phase that creates each group is shown in brackets. Column lists show the important
columns and constraints; every table also has `id` and timestamps.

### Built already

- Shopper accounts — Phase 1; catalog — Phase 2; inventory — Phase 3. See Part 1.
- Banners, invoices and invoice sequences — Phase 5. See Part 1, "Sales admin tables".
- Product reviews — Phase 6, as proposed plus moderation columns (`uuid`, `moderated_by`,
  `moderated_at`, `moderation_note`). See Part 1, "Review tables".
  The proposed `tax_invoices` table was built as `invoices`, with seller and buyer
  snapshots and a per-year sequence table.
- Shopper addresses, carts, wishlists, shipping methods, coupons, orders, payments,
  refunds, webhook ledger and shipments — Phase 4. See Part 1, "Commerce tables". Phase 4
  differs from the earlier proposal in these ways: carts store a token hash
  (`guest_token_hash`), not the token; `orders.idempotency_key` is unique per shopper, not
  globally; `orders` keeps shipping, coupon and seller-state snapshots; `refunds` has its
  own `idempotency_key`; `shipments` has no `status` or `shipping_method_id` (the order
  status and `orders.shipping_method_*` carry them) and is limited to one per order.

### Notifications

Shopper order notifications (Phase 4) use the existing `notifications` table
(polymorphic, works for `ShopperAccount`). A separate `notification_logs` table is added
only if delivery auditing is required.
