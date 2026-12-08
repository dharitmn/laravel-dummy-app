# API documentation

Base path: `/api/v1`. Authentication: Sanctum bearer token
(`Authorization: Bearer <token>`). Request and response bodies are JSON; send
`Accept: application/json` on every request. Every path under `/api/` answers errors as
JSON even without it.

Verified against the routes (`php artisan route:list --path=api/v1`) on 2026-12-08.
Part 3 lists the storefront website routes (Phase 6), which are HTML pages, not API.

## Response envelope (`App\Modules\Shared\Concerns\ApiResponses`)

Success:

```json
{ "success": true, "message": "optional", "data": {} }
```

Paginated success adds `meta` with `current_page`, `last_page`, `per_page` and `total`.
There is no `links` block. Delete endpoints answer 200 with `data: null`.

Errors:

| Status | Body |
| --- | --- |
| 401 | `{ "success": false, "message": "Unauthenticated.", "errors": null }` |
| 403 | `{ "success": false, "message": "<reason>", "errors": null }` |
| 404 | `{ "success": false, "message": "Resource not found.", "errors": null }` |
| 422 validation | Laravel format: `{ "message": "...", "errors": { "field": ["..."] } }` |
| 422 business rule | `{ "success": false, "message": "<reason for the user>", "errors": null }` |
| 429 | Laravel default: `{ "message": "Too Many Attempts." }` |

- A **business rule** error is any exception extending
  `App\Modules\Shared\Exceptions\BusinessRuleViolation` (`CartRuleViolation`,
  `CheckoutRuleViolation`, `CouponRuleViolation`, `OrderRuleViolation`,
  `PaymentRuleViolation`, `ShippingRuleViolation`, `WishlistRuleViolation`, and the catalog
  and inventory ones). Its `message` is written for the shopper and can be shown as is.
- Another shopper's order, or an unknown one, answers 404 with the envelope above.
- Another shopper's address, or an unknown one, answers 404 with the envelope too.

## Money and identifiers

- Amounts are strings with two decimals in INR (for example `"1499.00"`). The one
  exception is `amount` in the payment intent, which is an integer in paise because the
  gateway widget expects paise.
- Services compute in integer paise; the database stores `decimal(12,2)`.
- The client never sends prices or totals. The server prices the cart on every read,
  every quote and again under lock when the order is placed.
- Public identifiers (`id` fields, path parameters) are UUIDs. Products are also reachable
  by slug, categories and brands by slug, shipping methods by code.

## Tokens and audiences (built in Phase 1)

| Audience | Issued by | Token ability | Lifetime (config) | Route guard |
| --- | --- | --- | --- | --- |
| Staff (`App\Models\User`) | `POST /api/v1/admin/auth/login` | `staff` | `auth.api_tokens.staff_expiration_days`, default 30, env `STAFF_TOKEN_EXPIRATION_DAYS` | `auth:sanctum` + `audience:staff` |
| Shopper (`ShopperAccount`) | `POST /api/v1/register`, `POST /api/v1/login` | `shopper` | `auth.api_tokens.shopper_expiration_days`, default 60, env `SHOPPER_TOKEN_EXPIRATION_DAYS` | `auth:sanctum` + `audience:shopper` |

- The audience check requires both the right account model and the right ability. A token
  from the other audience gets **403**. An expired token gets **401**.
- Tokens issued before Phase 1 have the wildcard ability `*` and no expiry; they keep
  working for their own account type (see `KNOWN_ISSUES.md` K1).
- Logging in again with the same `device_name` replaces that device's token.
- Expired tokens are deleted daily by `sanctum:prune-expired --hours=24`.

## Part 1 — Staff API (built)

Served under **`/api/v1/admin`** only (route names `api.admin.*`), from each module's
`routes/api.php`. The legacy unprefixed `/api/v1` staff mount was removed in Phase 4
(`ModuleServiceProvider::loadStaffApiRoutes`): `/api/v1` belongs to the shopper API, and
old staff paths such as `/api/v1/auth/me` now answer 404.

All except login and forgot-password require a staff token. Rate limiters: `login` (5 per
minute per email and IP) on login, `6,1` on forgot-password. The other staff routes have no
rate limiter (the `api` middleware group only substitutes route bindings).

| Method | Path (after `/api/v1/admin`) | Name | Permission / notes |
| --- | --- | --- | --- |
| POST | /auth/login | auth.login | email, password, device_name. Returns `{user, token}`. Inactive users rejected |
| POST | /auth/forgot-password | auth.forgot-password | sends a staff reset link |
| POST | /auth/logout | auth.logout | revokes the current token |
| GET | /auth/me | auth.me | current user with roles and permissions |
| GET | /dashboard | dashboard | `dashboard.view`. Returns `stats` and `recent_activity`. `stats.users_total` is the staff count for users with `users.view`, otherwise `null`; `stats.commerce` (Phase 5) is `orders_today`, `sales_today`, `to_fulfil`, `awaiting_payment`, `failed_refunds` for users with `orders.view`, otherwise `null`. Since Phase 7 (D12) the CRM keys (`customers_*`, `projects_*`, `my_open_projects`) and `upcoming_deadlines` are no longer returned |
| GET | /notifications | notifications.index | own notifications |
| GET | /notifications/unread-count | notifications.unread-count | |
| PATCH | /notifications/{id}/read | notifications.read | |
| POST | /notifications/read-all | notifications.read-all | |
| DELETE | /notifications/{id} | notifications.destroy | |
| GET | /orders | orders.index | `orders.view`. Paginated `StaffOrderResource`. Query below |
| GET | /orders/{uuid} | orders.show | `orders.view` |
| GET | /orders/{uuid}/invoice | orders.invoice | `orders.view`. The order's GST invoice (Phase 5); 404 "This order has no invoice yet. It is issued when the order ships." |
| POST | /orders/{uuid}/status | orders.status | `orders.update`; `orders.cancel` when the target is `cancelled`; also `refunds.create` when the target is `returned` and the order has an online payment |
| POST | /orders/{uuid}/cancel | orders.cancel | `orders.cancel` |
| POST | /orders/{uuid}/return | orders.return | `orders.update`, plus `refunds.create` unless `refund` is false |
| POST | /orders/{uuid}/refunds | orders.refunds.store | `refunds.create`. Needs an `Idempotency-Key` header |
| GET | /reports/sales | reports.sales | `reports.view`. Sales and GST report (Phase 5), see below |
| GET | /permissions | permissions.index | `roles.view` |
| GET, POST | /roles | roles.index / store | `roles.*` |
| GET, PUT/PATCH, DELETE | /roles/{role} | roles.show / update / destroy | `super-admin` and `admin` roles cannot be changed or deleted |
| GET, POST | /users | users.index / store | `users.*`. Only a super-admin may grant `super-admin` |
| GET, PUT/PATCH, DELETE | /users/{user} | users.show / update / destroy | cannot delete self; only a super-admin may edit or delete a super-admin |
| POST | /profile | profile.update | own staff profile (multipart avatar) |
| PUT | /profile/password | profile.password | |
| GET, PUT | /settings | settings.index / update | `settings.view` / `settings.update`. Store, tax and payment keys are validated (GSTIN format, state code, non-negative numbers); `inventory.low_stock_threshold` must be a whole number from 0 (Phase 3); `store.address` max 500, `invoice.prefix` 1–4 capital letters or digits (uppercased first), `tax.shipping_sac_code` 4–8 digits (Phase 5) |

### Staff orders (Phase 4, `StaffOrderController`)

Every order endpoint answers with `StaffOrderResource`: the shopper's `OrderResource`
(see Part 2) plus `payment_gateway` (stored gateway name or `cod`), `customer`
(`id`, `name`, `email`, `phone`), `next_statuses` (from `OrderStatus::staffTransitions()`),
`cancellation_reason`, `cancelled_at`, `paid_at`, `invoice_number` (also on the shopper resource, detail only), `shipment` (`carrier`,
`tracking_number`, `tracking_url`, `shipped_at`, `delivered_at`, or null), `payments`
(`id`, `gateway`, `gateway_payment_id`, `amount`, `status`, `method`, `error`,
`captured_at`), `refunds` (`id`, `amount`, `reason`, `status`, `error`, `processed_at`)
and `history` (`from`, `to`, `actor`, `user`, `note`, `at`). The list loads items and the
customer only, so `addresses`, `timeline`, `shipment`, `payments`, `refunds` and `history`
are absent there.

| Endpoint | Body or query | Result |
| --- | --- | --- |
| GET /orders | `status` (an `OrderStatus` value), `payment_status` (a `PaymentStatus` value), `payment_method` (`cod` or `online`), `search` (max 100; order number, or shopper email, name or phone), `per_page` (1–100, default 20) | newest first by `placed_at` |
| POST /orders/{uuid}/status | `status` required, any `OrderStatus` except `pending_payment` and `payment_failed`; `note` (max 255); `carrier` (max 60), `tracking_number` (max 100), `tracking_url` (https URL, max 255) | Moves along `staffTransitions()`. `shipped` creates or updates the shipment; `delivered` sets `delivered_at` and records cash on delivery as paid; `cancelled` and `returned` run the cancel and return flows below. Message "Order {number} is now {label}." |
| POST /orders/{uuid}/cancel | `reason` required (max 255) | Allowed until the order ships. Releases reserved stock or restocks sold stock, gives the coupon use back, voids a pending payment and refunds captured online payments in full. Message "Order {number} cancelled." |
| POST /orders/{uuid}/return | `note` (max 255), `restock` (boolean, default true), `refund` (boolean, default true) | For shipped, out-for-delivery or delivered orders. Message "Order {number} marked returned." |
| POST /orders/{uuid}/refunds | header `Idempotency-Key` (8–100 chars, sent as `idempotency_key` in errors; a body `idempotency_key` is used when there is no header, which is how the admin form sends it; the stored key is a hash of the order and the client key, so the same key on another order is a new refund); `amount` (decimal, 2 places, min 0.01), `reason` required (max 255), `payment_id` (payment UUID, optional; default the oldest captured online payment) | **201**, message "Refund processed." or "Refund started." The same key returns the first refund. Over-refunding or an order without a refundable online payment is a 422 business rule error |

Wrong transitions answer 422 business rule errors such as "An order that is shipped
cannot be cancelled."

Moving an order to `shipped` issues its GST invoice in the same transaction (decision D8).
The admin web screens (`/orders`) use the same form requests as these endpoints
(`app/Modules/Order/Http/Requests`), so the rules and messages match.

### GST invoices (Phase 5, decision D8)

`GET /orders/{uuid}/invoice` (staff) and `GET /api/v1/orders/{id}/invoice` (shopper)
return the same `InvoiceResource`:

- `id` (UUID), `number` (`{invoice.prefix}-{FY}-{6-digit sequence}`, for example
  `INV-2627-000001`; at most 16 characters), `issued_at`, `financial_year` (`2627` for
  April 2026 to March 2027), `order_number`, `order_date`;
- `seller` (`legal_name`, `gstin`, `address`, `state_code`, `state_name`: the store
  settings when the invoice was issued) and `buyer` (`name`, `email`, `gstin`,
  `billing_address`, `shipping_address`: from the order's address snapshots);
- `supply_type` (`intra` or `inter`), `intra_state`, `place_of_supply` (`state_code`,
  `state_name`), `prices_include_gst`, `reverse_charge` (always false), `currency`;
- `lines`: `description`, `sku`, `hsn_sac`, `quantity`, `unit_price`, `discount`,
  `taxable_value`, `gst_rate`, `cgst`, `sgst`, `igst`, `total`. Shipping is its own line
  with the `tax.shipping_sac_code` setting as `hsn_sac`;
- `totals`: `taxable_value`, `cgst`, `sgst`, `igst`, `tax`, `grand_total`;
- `download_url`: a temporary signed link (30 minutes) to the printable HTML invoice at
  `/invoices/{uuid}` that needs no sign-in (route `shop.invoices.signed`, limiter `30,1`).

Invoice numbers are never reused and never change. Cancelling or returning after shipping
leaves the invoice as it is (decision D9; refunds are recorded separately).

### Sales and GST report (Phase 5, `GET /reports/sales`)

Query `from`, `to` (`Y-m-d`, default the first of this month to today; `to` must not be
before `from`; at most 366 days). Days are whole days in `shop.timezone`
(`SHOP_TIMEZONE`, default `Asia/Kolkata`). Response `data`:

- `from`, `to`, `timezone`;
- `totals`: `orders`, `sales` (grand totals of orders placed in the period that were not
  cancelled, failed or left unpaid), `refunds` (refunds processed in the period), `net`,
  `average_order`;
- `days`: one row per day, `date`, `orders`, `sales`, `refunds`, `net`;
- `top_products`: up to 10 rows, `product_id`, `name`, `units`, `sales`, by units;
- `gst`: invoices issued in the period, `invoices`, `taxable_value`, `cgst`, `sgst`,
  `igst`, `invoice_total`, and `by_rate` rows (`label` such as `18% GST` or `Shipping`,
  `taxable_value`, `cgst`, `sgst`, `igst`).

The admin screen `/reports/sales` shows the same data and downloads two CSV files:
`/reports/sales/daily.csv` and the GST invoice register `/reports/sales/invoices.csv`.

### Not in the staff API

- **Catalog** (Phase 2) and **inventory** (Phase 3) are managed in the admin web screens
  (`/admin/products`, `/admin/categories`, ..., `/admin/inventory/*`; all admin web screens
  are under `/admin` since Phase 6, D10). Their services already return the 422 envelope for rule
  violations, so API endpoints can be added on the same services when needed. The staff
  `GET /dashboard` response is unchanged; the low-stock counts appear on the web dashboard
  only.
- **Shipping methods** (Phase 4) are admin web screens only: `Route::resource('shipping-methods')`
  without `show` (`app/Modules/Shipping/routes/web.php`, session auth, `shipping_methods.*`
  permissions through `ShippingMethodPolicy`). Shoppers read active methods from
  `GET /api/v1/shipping-methods`.
- **Coupons, banners and shoppers** (Phase 5) are admin web screens only:
  `/admin/coupons`, `/admin/banners` (`coupons.*`, `banners.*`) and the read-only
  `/admin/customers` (`shoppers.view`; called "Customers" in the admin since Phase 7,
  `/admin/shoppers` redirects there).
- **Review moderation** (Phase 6, A21) is an admin web screen only: `/admin/reviews`
  (`reviews.view`), with `POST /admin/reviews/{uuid}/approve` and `/reject`
  (`reviews.moderate`, optional `note` up to 255 characters).

### Retired in Phase 7 (decision D12)

These staff endpoints were removed and now answer 404:

| Method | Path (after `/api/v1/admin`) | Was |
| --- | --- | --- |
| GET, POST | /customers | CRM customer list and create |
| GET, PUT/PATCH, DELETE | /customers/{uuid} | CRM customer read, update, soft delete |
| GET, POST | /projects | CRM project list and create |
| GET, PUT/PATCH, DELETE | /projects/{uuid} | CRM project read, update, soft delete |
| POST | /profile/fcm-token | staff app push token (the `users.fcm_token` column is kept) |

The staff app's web screens under `/mobile/*` were removed too. The CRM tables and rows are
kept; `php artisan crm:backup` and `crm:restore` still work on them.

## Part 2 — Shopper API

Route files: `app/Modules/*/routes/customer-api.php`, mounted under `/api/v1`, route
names `api.shop.*`. Auth column: **public** (no token), **guest or shopper** (a shopper
bearer token, or none with an optional `X-Cart-Token`), **shopper** (shopper bearer
token required).

### Rate limiters (`AppServiceProvider::boot`)

| Limiter | Limit | Key | Used on |
| --- | --- | --- | --- |
| `login` | 5 per minute | email + IP | POST /login |
| `register` | 5 per minute | IP | POST /register |
| `password-reset` | 5 per minute | email + IP | POST /forgot-password, /reset-password |
| `catalog` | 120 per minute | user id or IP | catalog routes, GET /shipping-methods, GET /products/{slug}/reviews |
| `api` | 60 per minute | user id or IP | cart routes, checkout, payments intent and verify, review eligibility and submit |
| `coupon` | 10 per minute | user id or IP | POST /coupons/apply |
| `webhooks` | 300 per minute | IP | POST /payments/webhook/{gateway} |

Profile, addresses, wishlist, orders, cart merge, logout and `me` have no limiter.

### Built in Phase 1

**POST /api/v1/register** — public, rate limit `register`

```json
{
  "name": "Asha Patel",
  "email": "asha@example.com",
  "phone": "9876543210",
  "password": "secret-pass-123",
  "password_confirmation": "secret-pass-123",
  "device_name": "pixel-9"
}
```

Rules: name required (max 120); email required (max 255), unique among shoppers, stored
lower case; phone optional (max 20); password confirmed, `Password::defaults()` (min 8;
production adds letters, mixed case, numbers, uncompromised); device_name required
(max 100).

Response **201**:

```json
{
  "success": true,
  "message": "Account created.",
  "data": {
    "account": { "uuid": "…", "name": "Asha Patel", "email": "asha@example.com", "phone": "9876543210", "email_verified": false, "created_at": "2026-12-07T10:00:00+00:00" },
    "token": "1|…"
  }
}
```

**POST /api/v1/login** — public, rate limit `login`. Body: `email`, `password`,
`device_name`. Response **200** "Login successful." with the same `data` shape as
register. Wrong credentials or an inactive account return **422** with an error on
`email`. Staff credentials do not work here, and shopper credentials do not work on the
staff login.

Since Phase 4, register and login also accept the `X-Cart-Token` header: the guest cart
it names is merged into the shopper's cart (see Cart).

**POST /api/v1/logout** — shopper. Revokes the current token. **200** "Logged out.".

**GET /api/v1/me** — shopper. Returns `{ "account": { … } }`. **200**.

### Built in Phase 4

#### Account

| Method | Path | Auth | Body | Response |
| --- | --- | --- | --- | --- |
| GET | /profile | shopper | | `{ account }` |
| PUT | /profile | shopper | `name` required (max 120), `phone` nullable (max 20) | `{ account }`, "Profile updated." |
| PUT | /profile/password | shopper | `current_password` required (must match), `password` + `password_confirmation` (`Password::defaults()`) | `data: null`, "Password changed. Other devices were signed out." Every other token of the shopper is deleted |
| POST | /forgot-password | public, `password-reset` | `email` required, email | Always 200 "If an account exists for that email, we have sent a password reset link." Uses the `shopper_accounts` broker; only active accounts get mail; the link points to `shop.password_reset_url` with `?token=…&email=…` |
| POST | /reset-password | public, `password-reset` | `token`, `email`, `password` + `password_confirmation` (`Password::defaults()`) | 200 "Password reset. Sign in with your new password." Deletes all the shopper's tokens. A bad or expired token is 422 on `email` |

`account` is `ShopperAccountResource`: `uuid`, `name`, `email`, `phone`,
`email_verified`, `created_at`.

#### Addresses (`ShopperAddressController`, own records only)

| Method | Path | Auth | Response |
| --- | --- | --- | --- |
| GET | /addresses | shopper | list (not paginated), default shipping first, then newest |
| POST | /addresses | shopper | **201** "Address saved." |
| PUT | /addresses/{id} | shopper | "Address updated." Send every field again |
| DELETE | /addresses/{id} | shopper | "Address deleted." Soft delete |

Body (POST and PUT): `label` (max 40), `recipient_name` required (max 120), `phone`
required (10-digit Indian mobile starting 6–9; `+91` or `0` prefixes and spaces are
stripped), `line1` required (max 255), `line2` and `landmark` (max 255), `city` required
(max 100), `state_code` required (a key of `config('india.gst_states')`), `postal_code`
required (6 digits, not starting with 0), `gstin` (15-character GSTIN, upper-cased; its
first two digits must equal `state_code`), `is_default_shipping`, `is_default_billing`
(booleans).

Defaults: the first address becomes default shipping and billing. Setting a default
clears it on the shopper's other addresses. A default cannot be switched off directly,
only moved by making another address the default. Deleting a default passes it to the
newest remaining address.

Address resource: `id` (UUID), `label`, `recipient_name`, `phone`, `line1`, `line2`,
`landmark`, `city`, `state_code`, `state` (name), `postal_code`, `country`, `gstin`,
`is_default_shipping`, `is_default_billing`.

#### Catalog (`StorefrontCatalogController`, public, limiter `catalog`)

Only published products in active categories (with active ancestors), with an active HSN
code and at least one active variant, are visible. Stock is the default warehouse's
`on_hand - reserved`.

| Method | Path | Response `data` |
| --- | --- | --- |
| GET | /home | `categories` (top level, `children` always `[]`), `featured` and `new_arrivals` (up to 12 product cards each, newest published first), `banners` (same as GET /banners, Phase 5) |
| GET | /categories | tree: `slug`, `name`, `description`, `children` (same shape) |
| GET | /brands | active brands: `slug`, `name`, `logo_url` |
| GET | /products | paginated product cards |
| GET | /products/search | same as /products, but `q` is required |
| GET | /products/{slug} | product detail; 404 when not visible |

Query for /products and /products/search: `q` (2–100 chars; matches product name, variant
SKU or brand name), `category` (slug; includes descendants), `brand` (comma-separated
slugs), `min_price`, `max_price` (numeric ≥ 0, `max_price` ≥ `min_price`; an active
variant must be in range), `in_stock` (boolean), `featured` (boolean), `sort` (`newest`
default, `price_asc`, `price_desc`, `name`), `per_page` (1–48, default 24), `page`.

Product card (`ProductSummaryResource`): `id`, `slug`, `name`, `brand` (`slug`, `name`,
or null when the brand is inactive), `category` (`slug`, `name`), `price_from` (lowest
active variant price), `mrp` (of the cheapest variant, may be null), `has_variants`,
`in_stock`, `is_featured`, `image` (`url`, `alt`, or null), `rating` (Phase 6: `average`
of approved reviews to one decimal or null, `count` of approved reviews).

Product detail (`ProductDetailResource`) adds `description`, `tax` (`hsn_code`,
`gst_rate`, `prices_include_gst`), `images` (`url`, `alt`, `variant_id`), `options`
(`attribute`, `values`) and `variants` (`id`, `sku`, `label`, `price`, `mrp`,
`attributes` [`attribute`, `value`], `in_stock`, `max_quantity` = lower of stock and
`shop.max_quantity_per_line`).

#### Reviews (Phase 6, `Review\Http\Controllers\Api\ReviewController`, decision D11)

| Method | Path | Auth | Response |
| --- | --- | --- | --- |
| GET | /products/{slug}/reviews | public, `catalog` | paginated approved reviews, newest first (10 per page); 404 when the product is not visible |
| GET | /products/{slug}/reviews/mine | shopper, `api` | `eligibility` (`can_review`, `already_reviewed`, `not_delivered`) and `review` (the shopper's own review with `status`, or null) |
| POST | /products/{slug}/reviews | shopper, `api` | body `rating` (required, integer 1–5), `title` (up to 120), `body` (up to 2000). 201 "Thank you. Your review will appear once it is approved." with the review (`status` `pending`) |

Review resource: `id` (UUID), `rating`, `title`, `body`, `author` (first name and last
initial, for example "Asha P."), `verified_purchase` (always true: only buyers can review),
`created_at`. The shopper's own review adds `status` (`pending`, `approved`, `rejected`) and
`status_label`.

Rules (A21): one review per shopper and product; the shopper needs an order containing the
product in status `delivered`, otherwise 422 "You can review a product once you have
received it."; a second review is 422 "You have already reviewed this product.". New
reviews are not shown or counted until staff approve them. There is no edit or delete
endpoint.

#### Banners (Phase 5)

**GET /banners** — public, limiter `catalog`. Up to 10 live banners (active, and inside
their optional `starts_at`/`ends_at` window) by `position`: `id` (UUID), `title`,
`subtitle`, `image_url`, `link_url` (an `https://` URL or a path in the app such as
`/products?category=bottles`, or null), `position`. Banners are managed in the admin at
`/admin/banners`.

#### Shipping methods

**GET /shipping-methods** — public, limiter `catalog`. Active methods by position:
`code`, `name`, `description`, `delivery_estimate`, `rate`, `free_over_amount` (or null),
`is_cod_available`. The charge for a real cart comes from the checkout quote, which
applies the free-shipping threshold.

#### Cart (`CartController`, guest or shopper, limiter `api`)

| Method | Path | Body | Response |
| --- | --- | --- | --- |
| GET | /cart | | the cart (`id: null` and no items when there is no cart yet) |
| POST | /cart/items | `variant_id` required (UUID), `quantity` required (integer 1–1000) | **201** "Added to cart." Adds to an existing line |
| PUT | /cart/items/{variant_id} | `quantity` required (integer 0–1000; `variant_id` prohibited) | "Cart updated." 0 removes the line |
| DELETE | /cart/items/{variant_id} | | "Removed from cart." |
| DELETE | /cart | | "Cart emptied." |
| POST | /cart/merge | header `X-Cart-Token` | shopper only (`auth:sanctum` + `audience:shopper`, no limiter). "Cart merged." |

Who owns the cart (`CartContext`): a valid shopper bearer token means the shopper's cart.
Without a bearer token the guest cart named by `X-Cart-Token` is used. An invalid bearer
token answers 401 (never treated as a guest); a staff token answers 403.

Guest token flow:

1. A guest adds the first item with no `X-Cart-Token` (or with an unknown or expired
   one). The server creates a cart and returns the plain token **once** as
   `data.cart_token` in the 201 response. Only its SHA-256 hash is stored.
2. The client sends it back in `X-Cart-Token` on every cart call. Each change extends the
   expiry to `shop.guest_cart_days` (default 30) days; expired guest carts are pruned daily.
3. On `POST /register` or `POST /login` with the header, the guest cart is merged into the
   shopper's cart: if the shopper has no cart, the guest cart becomes theirs; otherwise
   quantities of the same variant are added (capped at `shop.max_quantity_per_line`) and
   the guest cart is deleted. `POST /cart/merge` does the same for a client that is
   already signed in. An unknown token is ignored.

Rules (422 business rule errors): the variant must be for sale ("This item is not
available."), in stock ("This item is out of stock.", "Only N left in stock."), and at
most `shop.max_quantity_per_line` (default 10) per line ("You can buy at most N of this
item."). PUT, DELETE and clear on a missing cart answer "Your cart is empty."; PUT on a
missing line "This item is not in your cart." A cart never reserves stock.

Cart `data`: `id`, `currency`, `items`, `item_count`, `subtotal`, `has_problems`, plus
`cart_token` when a guest cart was just created. Each item: `variant_id`, `product`
(`id`, `slug`, `name`, `image`), `sku`, `label`, `quantity`, `unit_price`, `mrp`,
`line_total`, `in_stock`, `max_quantity`, `problem` (null, `unavailable`, `out_of_stock`,
`insufficient_stock` or `over_limit`). Lines with a problem are left out of
`item_count` and `subtotal` and block checkout until fixed.

#### Wishlist (`WishlistController`, shopper)

| Method | Path | Body | Response |
| --- | --- | --- | --- |
| GET | /wishlist | | list, not paginated |
| POST | /wishlist | `product_id` required (UUID), `variant_id` (UUID, a variant of that product) | **201** `{ id }` "Saved to your wishlist." Saving the same product and variant again returns the existing item |
| DELETE | /wishlist/{id} | | "Removed from your wishlist." Unknown ids are ignored |

Each listed item: `id`, `available`, `product` (a product card, or only `id` and `name`
when it can no longer be bought), `variant` (`id`, `label`, `price`, `in_stock`, or
null), `added_at`. Only sellable products can be added ("This product is not
available.", "This option is not available.").

#### Coupons

**POST /coupons/apply** — shopper, limiter `coupon`. Body: `code` required (max 40,
case-insensitive). Checks the code against the shopper's cart subtotal (lines without
problems) and returns `code`, `description`, `subtotal`, `discount`, "Coupon applied."
Nothing is saved; send `coupon_code` again with the quote and the checkout. Errors (422):
"This coupon code is not valid.", "This coupon is not active yet.", "This coupon has
expired.", "Add ₹X or more to your cart to use this coupon.", "This coupon has been fully
used.", "You have already used this coupon."

#### Checkout quote

**POST /checkout/quote** — shopper, limiter `api`. Prices the shopper's cart; nothing is
reserved or saved.

| Field | Rules |
| --- | --- |
| `shipping_address_id` | required, UUID of one of the shopper's addresses (not deleted) |
| `billing_address_id` | optional, same rule; defaults to the shipping address |
| `shipping_method` | required, method `code` (max 50) |
| `coupon_code` | optional (max 40) |
| `payment_method` | optional, `online` or `cod`; with `cod` the quote fails when cash on delivery is not allowed |

Pricing (decision A18): place of supply is the shipping address state. Same state as
`store.state_code` gives `supply_type` `intra` (CGST + SGST at half the rate each),
otherwise `inter` (IGST). With `tax.prices_include_gst` on (default), catalogue prices
include GST: tax is taken out and the line total stays as shown. Coupons discount goods
only, spread across lines before tax. Shipping charges exclude GST; when
`tax.shipping_gst_rate` is set, GST is added on top of the charge. The free-shipping
threshold compares against the goods subtotal after discount. `shipping_total` is the
charge before GST; the shipping GST is in the tax totals and in `grand_total`.

Errors (422): "Your cart is empty.", "Some items in your cart are no longer available in
the quantity chosen. Review your cart.", "This shipping method is not available for your
order.", "Cash on delivery is not available for this order.", "Checkout is not available
yet: the store state is not set up.", and the coupon errors above.

Example: 2 × ₹590 (18% GST, price includes GST), Standard shipping ₹50 with
`tax.shipping_gst_rate` 18, shipping to the store's own state:

```json
{
  "success": true,
  "message": null,
  "data": {
    "currency": "INR",
    "supply_type": "intra",
    "place_of_supply": "24",
    "prices_include_gst": true,
    "items": [
      {
        "variant_id": "9b2f…",
        "product_name": "Steel Water Bottle",
        "variant_label": "1 L",
        "sku": "BOTTLE-1L",
        "hsn_code": "7323",
        "gst_rate": "18.00",
        "quantity": 2,
        "unit_price": "590.00",
        "subtotal": "1180.00",
        "discount": "0.00",
        "taxable_value": "1000.00",
        "cgst": "90.00",
        "sgst": "90.00",
        "igst": "0.00",
        "line_total": "1180.00"
      }
    ],
    "shipping": { "method": "standard", "name": "Standard", "charge": "50.00", "gst_rate": "18.00", "tax": "9.00" },
    "coupon": null,
    "subtotal": "1180.00",
    "discount_total": "0.00",
    "shipping_total": "50.00",
    "taxable_total": "1050.00",
    "cgst_total": "94.50",
    "sgst_total": "94.50",
    "igst_total": "0.00",
    "tax_total": "189.00",
    "grand_total": "1239.00",
    "payment": { "method": null, "cod_available": true }
  }
}
```

`taxable_total` + `tax_total` = `grand_total`. With a coupon, `coupon` is
`{ "code", "discount" }`.

#### Place order

**POST /checkout** — shopper, limiter `api`. Same body as the quote, but
`payment_method` is required. Header **`Idempotency-Key`** required: 8–100 characters of
letters, digits, `.`, `-`, `:` or `_` (otherwise 422 validation error on
`idempotency_key`).

- **201** with the order (`OrderResource`). Message "Order placed." for cash on delivery,
  "Order placed. Complete the payment to confirm it." for online.
- The same key with the same body returns the first order with **200** "Order already
  placed." The same key with a different body is a 422 business rule error ("This
  Idempotency-Key was already used for a different checkout. Send a new key.").
- Everything is priced again under lock. Cash on delivery sells the stock and the order
  starts `confirmed`; online payment reserves the stock until `shop.payment_window_minutes`
  (default 30) pass and the order starts `pending_payment`. The coupon use is recorded and
  the cart is emptied, all in one transaction.
- Online orders need a grand total of at least ₹1.00 ("Online payment needs an order total
  of at least ₹1.00."). If stock rows stay locked too long the answer is 422 "Many people
  are checking out right now. Please try again in a moment." and nothing is saved; the
  same key can be sent again.

#### Orders (`ShopperOrderController`, shopper, own orders only)

| Method | Path | Body or query | Response |
| --- | --- | --- | --- |
| GET | /orders | `per_page` (1–50, default 15) | paginated, newest first; items only (no `addresses` or `timeline`) |
| GET | /orders/{id} | | order with addresses, shipment and timeline |
| POST | /orders/{id}/cancel | `reason` (max 255, default "Cancelled by the customer.") | "Order cancelled." or, when an online payment is refunded, "Order cancelled. Your refund has been started." |
| GET | /orders/{id}/invoice | | the GST invoice (Phase 5, see Part 1 "GST invoices"); 404 until the order ships |

The shopper may cancel while the order is `pending_payment`, `confirmed` or `processing`
(`can_cancel`); later it is 422 "This order can no longer be cancelled. Contact us if you
need help." Cancelling releases or restocks the stock, gives the coupon use back and
refunds captured online payments in full.

`OrderResource` fields: `id`, `number`, `status`, `status_label`, `payment_status`,
`fulfilment_status`, `payment_method` (`online` or `cod`), `currency`, money totals as in
the quote plus `refunded_total`, `supply_type`, `shipping_method` (`code`, `name`),
`coupon_code`, `can_cancel`, `payment_due_by` (end of the payment window, or null),
`invoice_number` (detail only, null until the order ships; Phase 5), `placed_at`, `items`, `addresses` (`shipping` and `billing` snapshots), `shipment` (detail only, Phase 7.3: `carrier`, `tracking_number`, `tracking_url`, `shipped_at`, `delivered_at`; null until the order ships) and `timeline`
(`status`, `note`, `at`). Status values: `OrderStatus` (`pending_payment`, `confirmed`,
`processing`, `packed`, `shipped`, `out_for_delivery`, `delivered`, `cancelled`,
`payment_failed`, `returned`), `PaymentStatus` (`pending`, `paid`, `failed`,
`partially_refunded`, `refunded`, `voided`), `FulfilmentStatus` (`unfulfilled`,
`packed`, `shipped`, `delivered`, `returned`, `cancelled`).

Example (the order placed from the quote above, online payment):

```json
{
  "id": "5c1e…",
  "number": "ORD-261207-K7Q2MX",
  "status": "pending_payment",
  "status_label": "Awaiting payment",
  "payment_status": "pending",
  "fulfilment_status": "unfulfilled",
  "payment_method": "online",
  "currency": "INR",
  "subtotal": "1180.00",
  "discount_total": "0.00",
  "shipping_total": "50.00",
  "taxable_total": "1050.00",
  "cgst_total": "94.50",
  "sgst_total": "94.50",
  "igst_total": "0.00",
  "tax_total": "189.00",
  "grand_total": "1239.00",
  "refunded_total": "0.00",
  "supply_type": "intra",
  "shipping_method": { "code": "standard", "name": "Standard" },
  "coupon_code": null,
  "can_cancel": true,
  "payment_due_by": "2026-12-07T10:30:00+00:00",
  "placed_at": "2026-12-07T10:00:00+00:00",
  "items": [
    {
      "product_name": "Steel Water Bottle",
      "variant_label": "1 L",
      "sku": "BOTTLE-1L",
      "hsn_code": "7323",
      "gst_rate": "18.00",
      "quantity": 2,
      "unit_price": "590.00",
      "discount": "0.00",
      "taxable_value": "1000.00",
      "cgst": "90.00",
      "sgst": "90.00",
      "igst": "0.00",
      "line_total": "1180.00"
    }
  ],
  "addresses": {
    "shipping": { "recipient_name": "Asha Patel", "phone": "9876543210", "line1": "12 Lake Road", "line2": null, "landmark": null, "city": "Ahmedabad", "state_code": "24", "state_name": "Gujarat", "postal_code": "380001", "country": "IN", "gstin": null },
    "billing": { "recipient_name": "Asha Patel", "phone": "9876543210", "line1": "12 Lake Road", "line2": null, "landmark": null, "city": "Ahmedabad", "state_code": "24", "state_name": "Gujarat", "postal_code": "380001", "country": "IN", "gstin": null }
  },
  "timeline": [
    { "status": "pending_payment", "note": "Order placed.", "at": "2026-12-07T10:00:00+00:00" }
  ]
}
```

#### Payments (`PaymentController`, shopper, limiter `api`)

**POST /payments/intent** — body `order_id` required (UUID of the shopper's order).
Creates a gateway order for the order's grand total, or reuses an open attempt for the same
amount. Response `data`:

```json
{
  "payment_id": "a41d…",
  "gateway": "razorpay",
  "key_id": "rzp_test_…",
  "gateway_order_id": "order_…",
  "amount": 123900,
  "currency": "INR",
  "order_id": "5c1e…",
  "order_number": "ORD-261207-K7Q2MX",
  "pay_by": "2026-12-07T10:30:00+00:00",
  "prefill": { "name": "Asha Patel", "email": "asha@example.com", "contact": "9876543210" }
}
```

`amount` is in paise. Errors (422): "This order is paid on delivery.", "This order is
already paid.", "This order can no longer be paid.", "The time to pay for this order has
run out. Place the order again.", "Payment could not be started. Try again in a moment."

**POST /payments/verify** — body `order_id` required (UUID), `gateway_order_id` required
(max 64), `gateway_payment_id` required (max 64), `signature` required (max 256), as
returned by the gateway checkout widget. The signature is checked on the server and the
payment is then read from the gateway. Response: the order (`OrderResource`) with message
"Payment received. Your order is confirmed.", "Payment not completed.", or, for a payment
that arrived after the order was cancelled, expired or already paid, "We received this
payment after the order was closed or already paid. It is being refunded automatically."
Errors (422):
"Payment verification failed." (unknown gateway order or bad signature), "We could not
confirm the payment yet. It will be confirmed automatically once we hear from the payment
gateway."

#### Payment webhook

**POST /payments/webhook/{gateway}** — no token, limiter `webhooks`. `{gateway}` is
lower-case letters (`razorpay`; `fake` exists for tests and answers 404 in production).
Configure Razorpay to call `/api/v1/payments/webhook/razorpay`.

- The raw request body is verified with HMAC-SHA256 against `RAZORPAY_WEBHOOK_SECRET`
  using the `X-Razorpay-Signature` header. `X-Razorpay-Event-Id` identifies the delivery;
  without it a SHA-256 of the body is used.
- **200** `{ "success": true, "message": "Received." }` for a new event (stored in
  `payment_webhook_events` and processed by the queued `ProcessPaymentWebhook` job), or
  `"Already received."` for a repeated event id.
- **400** `{ "success": false, "message": "Invalid webhook signature." }` (or
  `"Invalid webhook body."` when the body is not a JSON object).
- **404** `{ "success": false, "message": "Unknown gateway." }` for a gateway not in
  `shop.payment_gateways`.
- Handled events: `payment.*` and `order.paid` (matched by the gateway order id; payments
  for gateway orders the store did not create are ignored) and `refund.*` (refund status).

### Payment flow (online orders)

1. **Place the order**: `POST /checkout` with `payment_method: "online"`. The order is
   `pending_payment`, stock is reserved and `payment_due_by` is set
   (`shop.payment_window_minutes`, default 30).
2. **Intent**: `POST /payments/intent` returns the gateway order id, public key and
   amount in paise.
3. **Gateway checkout**: the app opens the Razorpay widget with those values.
4. **Verify**: the app sends the widget's ids and signature to `POST /payments/verify`.
   The server checks the signature and reads the payment from Razorpay; a captured payment
   of the exact amount and currency confirms the order (reservation becomes a sale,
   status `confirmed`, payment `paid`).
5. **Webhook is the source of truth**: Razorpay's webhook confirms the order even if the
   app never calls verify. Events can arrive late, twice or out of order; a capture
   confirms an order only once and a failure never undoes a capture. A captured amount or
   currency that differs from the order is logged as critical and does not confirm it.
6. **Expiry**: the scheduled `orders:expire-unpaid` command (every five minutes,
   `routes/console.php`) first asks the gateway for each overdue order's payments, then
   releases the stock and the coupon use and marks the order `payment_failed`. If the
   gateway cannot be reached the order waits for the next run.
7. **Late payments**: a payment captured for an order that was already cancelled, expired
   or paid is refunded in full automatically (idempotency key `auto-{payment uuid}`).

Cash on delivery creates no payment intent. The order is `confirmed` at once and recorded
as paid when staff mark it delivered.

### Planned (not built)

| Area | Endpoints | Auth | Phase |
| --- | --- | --- | --- |
| Shopper notifications | list and mark read | shopper | not scheduled; order notifications are stored in `notifications`, but only the staff API reads that table |

## Part 3 — Storefront website routes (Phase 6, decision D10)

HTML pages, not API. Route files: `app/Modules/*/routes/storefront.php`, mounted at the
site root with middleware `web` and route names `shop.*`. They call the same services and
resources as Part 2. **guest or shopper**: anyone (a guest's cart token is kept in the
session and the cart joins the account on sign-in); **shopper**: `auth:customer`, guests
are sent to `/login`. Another shopper's address or order answers 404.

| Path | Auth | Page or action |
| --- | --- | --- |
| `/` | public | home: banners, categories, featured, new arrivals (inside the NativePHP shell every address opens the customer app under `/app`, Part 4) |
| `/products`, `/categories/{slug}` | public | listing with the API's filters (`q`, `brand`, `min_price`, `max_price`, `in_stock`, `featured`, `sort`); invalid values are ignored; filtered and search views are `noindex` |
| `/products/{slug}` | public | product page (variants, stock, add to cart, wishlist, reviews); 404 when not visible |
| `POST /products/{slug}/reviews` | shopper | submit a review (same rules as the API) |
| `/login`, `/register`, `/forgot-password`, `/reset-password`, `POST /logout` | guest (logout: shopper) | shopper sign-in on guard `customer`; limiters `login`, `register`, `password-reset`; the reset mail links to `/reset-password` by default (`SHOP_PASSWORD_RESET_URL`) |
| `/cart`, `POST /cart/items`, `PATCH`/`DELETE /cart/items/{variant uuid}` | guest or shopper, `api` | cart page and changes |
| `/wishlist`, `POST /wishlist`, `DELETE /wishlist/{item}` | shopper | wishlist |
| `/checkout` (GET query `address`, `billing`, `shipping`, `coupon`, `payment`), `POST /checkout/addresses`, `POST /checkout` | shopper, `api` | checkout with a server-side quote; the place-order form carries a server-issued idempotency key; totals posted by the browser are ignored |
| `/checkout/orders/{uuid}` | shopper | order confirmation |
| `/checkout/orders/{uuid}/pay`, `POST .../verify` | shopper, `api` | online payment: opens Razorpay Checkout for the server-created gateway order; the widget's ids and signature are verified by `PaymentService::verify()` |
| `/account`, `/account/profile` (GET, PUT), `PUT /account/password` (`login` limiter) | shopper | overview, profile, password change (signs out the app's tokens and renews the session) |
| `/account/addresses` (resource without `show`) | shopper | address book |
| `/account/orders`, `/account/orders/{uuid}`, `POST .../cancel`, `GET .../invoice` | shopper | order history, order page with timeline, cancel, invoice download (redirects to the signed invoice link once the order has shipped) |
| `/invoices/{uuid}` | signed URL | printable invoice (`shop.invoices.signed`, see "GST invoices") |

Admin pages are under `/admin` (`routes/web.php` of each module, guard `web`, sign-in at
`/admin/login`). Pre-Phase 6 admin URLs such as `/dashboard` or `/catalog/products` answer
301 to their `/admin` path.

## Part 4 — Customer app screens (Phase 7.3, decision D13)

HTML screens of the NativePHP customer app, not API. Root `routes/mobile.php`, prefix
`/app`, names `app.*`, middleware `web`. They exist only inside the app, in tests and in a
`native:jump` session; on the web server `/app` answers 404. Every screen calls Part 2
through `MobileApp\Support\ShopApi` with the shopper token from the encrypted
`TokenStore`; nothing is read from the phone's own database. **signed in**: the
`RequireShopper` middleware sends signed-out visitors to `/app/login` and back afterwards.

| Path | Access | Screen or action (API calls) |
| --- | --- | --- |
| `/app` | public | home (`GET /home`); first launch goes to `/app/welcome` (onboarding) |
| `/app/categories`, `/app/categories/{slug}`, `/app/products` | public | categories and listing with `q`, `brand`, `min_price`, `max_price`, `in_stock`, `sort`, `page` (`GET /categories`, `GET /products`) |
| `/app/products/{slug}` | public | product, variants, reviews; review form when eligible (`GET /products/{slug}`, `.../reviews`, `.../reviews/mine`) |
| `/app/cart`, `POST /app/cart/items`, `PUT`/`DELETE /app/cart/items/{variant}` | public | cart (`/cart`, `/cart/items`); a guest's `cart_token` is kept and sent as `X-Cart-Token` |
| `/app/login`, `/app/register`, `/app/forgot-password`, `/app/reset-password` | public | sign-in and registration (`POST /login`, `/register`; the token is stored), password reset (`/forgot-password`, `/reset-password`) |
| `POST /app/logout` | signed in | `POST /logout`; forgets the token and the saved personal screens |
| `/app/wishlist`, `POST /app/wishlist`, `DELETE /app/wishlist/{item}`, `POST /app/products/{slug}/reviews` | signed in | wishlist and reviews |
| `/app/checkout`, `POST /app/checkout` | signed in | `GET /cart`, `/addresses`, `/shipping-methods`, `POST /checkout/quote`; places with `POST /checkout` and an `Idempotency-Key`; no address yet opens the address form and returns |
| `/app/checkout/orders/{id}`, `/app/checkout/orders/{id}/pay`, `POST .../pay` | signed in | confirmation; Razorpay Checkout for `POST /payments/intent`; the widget's ids and signature go to `POST /payments/verify` |
| `/app/account`, `/app/account/profile` (GET, PUT), `PUT /app/account/password` | signed in | profile (`/profile`, `/profile/password`) |
| `/app/account/addresses` (create, store, edit, update, destroy) | signed in | address book (`/addresses`) |
| `/app/account/orders`, `/app/account/orders/{id}`, `POST .../cancel`, `GET .../invoice` | signed in | orders with tracking (`shipment`) and timeline, cancel, GST invoice |

Inside the app the `RouteIntoApp` middleware sends GET requests for website addresses to
these screens: `/products/x`, `/categories/x`, `/cart`, `/wishlist`, `/checkout...`,
`/login`, `/register`, `/forgot-password`, `/reset-password` and `/account...` keep their
path under `/app`; any other address (including `/` and `/admin`) opens `/app`. Deep links
(`dummyapp://products/x`) arrive as such paths.
