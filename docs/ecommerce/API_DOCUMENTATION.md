# API documentation

Base path: `/api/v1`. Authentication: Sanctum bearer token
(`Authorization: Bearer <token>`). Request and response bodies are JSON; send
`Accept: application/json`.

## Response envelope (`App\Modules\Shared\Concerns\ApiResponses`)

Success:

```json
{ "success": true, "message": "optional", "data": {} }
```

Paginated success adds `meta` with `current_page`, `last_page`, `per_page` and `total`.
There is no `links` block.

Errors:

| Status | Body |
| --- | --- |
| 401 | `{ "success": false, "message": "Unauthenticated.", "errors": null }` |
| 403 | `{ "success": false, "message": "<reason>", "errors": null }` |
| 404 | `{ "success": false, "message": "Resource not found.", "errors": null }` |
| 422 | Laravel validation format: `{ "message": "...", "errors": { "field": ["..."] } }` |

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

Served under **`/api/v1/admin`** (route names `api.admin.*`). Until Phase 4 the same
routes are also served at the legacy unprefixed `/api/v1` paths (route names `api.*`)
for staff app builds already installed on phones. The current staff app uses `/admin`.
All except login and forgot-password require a staff token. Rate limiters: `login` (5 per
minute per email and IP) on login, `6,1` on forgot-password, `api` overall.

| Method | Path (after `/api/v1/admin`) | Name | Permission / notes |
| --- | --- | --- | --- |
| POST | /auth/login | auth.login | email, password, device_name. Returns `{user, token}`. Inactive users rejected |
| POST | /auth/forgot-password | auth.forgot-password | sends a staff reset link |
| POST | /auth/logout | auth.logout | revokes the current token |
| GET | /auth/me | auth.me | current user with roles and permissions |
| GET | /dashboard | dashboard | `dashboard.view`. Returns `stats`, `recent_activity`, `upcoming_deadlines`. CRM numbers in `stats` are `null`, `projects_by_status` is empty and `upcoming_deadlines` is `[]` for users without `customers.view` / `projects.view` (since Phase 2) |
| GET, POST | /customers | customers.index / store | CRM. `customers.view` / `customers.create`. Query: search, status, per_page |
| GET, PUT/PATCH, DELETE | /customers/{uuid} | customers.show / update / destroy | CRM. `customers.*`. Soft delete |
| GET, POST | /projects | projects.index / store | CRM. `projects.view` / `projects.create`. Query: search, status, priority, customer, mine |
| GET, PUT/PATCH, DELETE | /projects/{uuid} | projects.show / update / destroy | CRM. Staff may update only assigned projects |
| GET | /notifications | notifications.index | own notifications |
| GET | /notifications/unread-count | notifications.unread-count | |
| PATCH | /notifications/{id}/read | notifications.read | |
| POST | /notifications/read-all | notifications.read-all | |
| DELETE | /notifications/{id} | notifications.destroy | |
| GET | /permissions | permissions.index | `roles.view` |
| GET, POST | /roles | roles.index / store | `roles.*` |
| GET, PUT/PATCH, DELETE | /roles/{role} | roles.show / update / destroy | `super-admin` and `admin` roles cannot be changed or deleted |
| GET, POST | /users | users.index / store | `users.*`. Only a super-admin may grant `super-admin` |
| GET, PUT/PATCH, DELETE | /users/{user} | users.show / update / destroy | cannot delete self; only a super-admin may edit or delete a super-admin |
| POST | /profile | profile.update | own staff profile (multipart avatar) |
| PUT | /profile/password | profile.password | |
| POST | /profile/fcm-token | profile.fcm-token | stores device push token |
| GET, PUT | /settings | settings.index / update | `settings.view` / `settings.update`. Store, tax and payment keys are validated (GSTIN format, state code, non-negative numbers); `inventory.low_stock_threshold` must be a whole number from 0 (Phase 3) |

There is no staff catalog API yet: the catalog is managed in the admin web screens
(`/catalog/*`, Phase 2). Catalog services already return 422 JSON envelopes for rule
violations, so API endpoints can be added on the same services when needed. The same holds
for inventory (Phase 3): stock is managed in the admin web screens (`/inventory/*`), and
`InventoryRuleViolation` returns the same 422 envelope. The staff `GET /dashboard` response
is unchanged; the low-stock counts appear on the web dashboard only.

Planned: **Phase 4** removes the legacy unprefixed mount. **Phase 7** switches off the CRM
endpoints with `crm.api_enabled=false` (D1).

## Part 2 — Shopper API

Route file: `app/Modules/Account/routes/customer-api.php`, mounted under `/api/v1`, route
names `api.shop.*`.

### Built in Phase 1

**POST /api/v1/register** — public, rate limit `register` (5 per minute per IP)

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

Rules: name required (max 120); email required, unique among shoppers, stored lower case;
phone optional (max 20); password confirmed, `Password::defaults()` (min 8; production
adds letters, mixed case, numbers, uncompromised); device_name required (max 100).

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
`device_name`. Response **200** with the same `data` shape as register. Wrong credentials
or an inactive account return **422** with an error on `email`. Staff credentials do not
work here, and shopper credentials do not work on the staff login.

**POST /api/v1/logout** — shopper token. Revokes the current token. **200**.

**GET /api/v1/me** — shopper token. Returns `{ "account": { … } }`. **200**.

### Planned (not built)

| Area | Endpoints | Auth | Phase |
| --- | --- | --- | --- |
| Password reset | POST /forgot-password, /reset-password | public | 4 or 6 |
| Public catalog | GET /home, /categories, /products, /products/{slug}, /products/search, /banners | none | 4 |
| Profile | GET, PUT /profile | shopper | 4 |
| Addresses | GET, POST /addresses; PUT, DELETE /addresses/{id} | shopper, own records only | 4 |
| Cart | GET /cart; POST /cart/items; PUT, DELETE /cart/items/{id} | guest cart token or shopper | 4 |
| Wishlist | GET, POST /wishlist; DELETE /wishlist/{id} | shopper | 4 |
| Checkout | POST /coupons/apply, /checkout/quote, /checkout | shopper | 4 |
| Orders | GET /orders, /orders/{id}; POST /orders/{id}/cancel | shopper, own orders only | 4 |
| Payments | POST /payments/intent, /payments/verify | shopper | 4 |
| Webhooks | POST /payments/webhook/razorpay | Razorpay signature, no token | 4 |

Planned rules:

- Every list endpoint paginates with the `meta` block above.
- Amounts are strings with two decimals in INR (for example `"1499.00"`). The client never
  sends prices or totals; the server recomputes them for every quote and order.
- `POST /checkout/quote` returns line items with `hsn_code`, `gst_rate`, `taxable_value`,
  `cgst`, `sgst`, `igst`, plus `shipping_total`, `discount_total`, `tax_total`,
  `grand_total` and `supply_type` (`intra` or `inter`).
- `POST /checkout` requires an `Idempotency-Key` header. Repeating the same key returns
  the original order instead of creating a second one.
- `POST /payments/intent` creates a Razorpay order on the server and returns its ID, the
  public key ID and the amount. `POST /payments/verify` checks the Razorpay signature on
  the server. The webhook remains the source of truth for the final payment status.
- Cash on delivery is chosen at checkout as a payment method; it creates no payment intent.
