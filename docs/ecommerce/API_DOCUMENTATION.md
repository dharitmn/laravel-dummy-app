# API documentation

Base path: `/api/v1`. Authentication: Sanctum bearer token
(`Authorization: Bearer <token>`). Request and response bodies are JSON.

## Response envelope (existing, `App\Modules\Shared\Concerns\ApiResponses`)

Success:

```json
{ "success": true, "message": "optional", "data": {} }
```

Paginated success adds `meta` with `current_page`, `last_page`, `per_page` and `total`.
There is no `links` block.

Error:

```json
{ "success": false, "message": "What went wrong", "errors": { "field": ["..."] } }
```

Unauthenticated API requests return 401 with `"message": "Unauthenticated."`.
Unknown API resources return 404 with `"message": "Resource not found."`.

## Part 1 — Existing staff endpoints (verified with `php artisan route:list --path=api/v1`)

These serve the **staff** mobile app and integrations. All except login and
forgot-password require `auth:sanctum`. Rate limiters: `login` on login, `6,1` on
forgot-password, `api` overall.

| Method | Path | Name | Permission / notes |
| --- | --- | --- | --- |
| POST | /auth/login | api.auth.login | email, password, device_name. Returns a token. Inactive users rejected |
| POST | /auth/forgot-password | api.auth.forgot-password | sends reset link |
| POST | /auth/logout | api.auth.logout | revokes current token |
| GET | /auth/me | api.auth.me | current user with roles and permissions |
| GET | /dashboard | api.dashboard | `dashboard.view` |
| GET, POST | /customers | api.customers.index / store | CRM. `customers.view` / `customers.create`. Query: search, status, per_page |
| GET, PUT/PATCH, DELETE | /customers/{uuid} | api.customers.show / update / destroy | CRM. `customers.*`. Soft delete |
| GET, POST | /projects | api.projects.index / store | CRM. `projects.view` / `projects.create`. Query: search, status, priority, customer, mine |
| GET, PUT/PATCH, DELETE | /projects/{uuid} | api.projects.show / update / destroy | CRM. Staff may update only assigned projects |
| GET | /notifications | api.notifications.index | own notifications |
| GET | /notifications/unread-count | api.notifications.unread-count | |
| PATCH | /notifications/{id}/read | api.notifications.read | |
| POST | /notifications/read-all | api.notifications.read-all | |
| DELETE | /notifications/{id} | api.notifications.destroy | |
| GET | /permissions | api.permissions.index | `roles.view` |
| GET, POST | /roles | api.roles.index / store | `roles.*` |
| GET, PUT/PATCH, DELETE | /roles/{role} | api.roles.show / update / destroy | `admin` role cannot be changed |
| GET, POST | /users | api.users.index / store | `users.*` |
| GET, PUT/PATCH, DELETE | /users/{user} | api.users.show / update / destroy | cannot delete self |
| POST | /profile | api.profile.update | own staff profile |
| PUT | /profile/password | api.profile.password | |
| POST | /profile/fcm-token | api.profile.fcm-token | stores device push token |
| GET, PUT | /settings | api.settings.index / update | `settings.view` / `settings.update` |

Known gaps: tokens never expire and carry no abilities (`KNOWN_ISSUES.md` K1).

### Planned changes to staff endpoints (D2, D4)

1. **Phase 1:** every staff endpoint above is also served under `/api/v1/admin/*` with
   `abilities:staff`. Staff tokens get the `staff` ability and an expiry. The staff mobile
   app switches to the `/admin` prefix.
2. **Phase 4:** the unprefixed staff routes are removed so customer routes such as
   `/api/v1/profile` can use those paths.
3. **Phase 7:** the CRM endpoints are switched off with `crm.api_enabled=false` (D1).

## Part 2 — Planned customer endpoints (not built)

All customer endpoints that need login require a Sanctum token issued to a
`ShopperAccount` with the `shopper` ability. A staff token is rejected on these routes,
and a shopper token is rejected on `/api/v1/admin/*`.

| Area | Endpoints | Auth | Phase |
| --- | --- | --- | --- |
| Shopper auth | POST /register, /login, /logout; GET /me | public, then shopper | 1 |
| Public catalog | GET /home, /categories, /products, /products/{slug}, /products/search, /banners | none | 4 |
| Profile | GET, PUT /profile | shopper | 4 |
| Addresses | GET, POST /addresses; PUT, DELETE /addresses/{id} | shopper, own records only | 4 |
| Cart | GET /cart; POST /cart/items; PUT, DELETE /cart/items/{id} | guest cart token or shopper | 4 |
| Wishlist | GET, POST /wishlist; DELETE /wishlist/{id} | shopper | 4 |
| Checkout | POST /coupons/apply, /checkout/quote, /checkout | shopper | 4 |
| Orders | GET /orders, /orders/{id}; POST /orders/{id}/cancel | shopper, own orders only | 4 |
| Payments | POST /payments/intent, /payments/verify | shopper | 4 |
| Webhooks | POST /payments/webhook/razorpay | Razorpay signature, no token | 4 |

### Planned rules

- Login: `POST /login` takes email, password and device_name, and returns a token with the
  `shopper` ability and an expiry. Rate-limited by email and IP.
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
