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

## Part 1 — Existing endpoints (verified with `php artisan route:list --path=api/v1`)

These serve the **staff** mobile app and integrations. All except login and
forgot-password require `auth:sanctum`. Rate limiters: `login` on login, `6,1` on
forgot-password, `api` overall.

| Method | Path | Name | Permission / notes |
| --- | --- | --- | --- |
| POST | /auth/login | api.auth.login | email, password, device_name. Returns a token. Inactive users rejected |
| POST | /auth/forgot-password | api.auth.forgot-password | sends reset link |
| POST | /auth/logout | api.auth.logout | revokes current token |
| GET | /auth/me | api.auth.me | current user, roles, permissions |
| GET | /dashboard | api.dashboard | `dashboard.view` |
| GET, POST | /customers | api.customers.index / store | `customers.view` / `customers.create`. Query: search, status, per_page |
| GET, PUT/PATCH, DELETE | /customers/{uuid} | api.customers.show / update / destroy | `customers.*`. Soft delete |
| GET, POST | /projects | api.projects.index / store | `projects.view` / `projects.create`. Query: search, status, priority, customer, mine |
| GET, PUT/PATCH, DELETE | /projects/{uuid} | api.projects.show / update / destroy | staff may update only assigned projects |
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

Known gaps: tokens never expire and carry no abilities (see `KNOWN_ISSUES.md`).

## Part 2 — Planned customer endpoints (not built)

Approved shape from the project brief. Paths may shift where they collide with the
existing staff endpoints; the plan is to move staff endpoints under `/api/v1/admin/*`
when the customer API is introduced (depends on decision D4).

| Area | Endpoints | Auth |
| --- | --- | --- |
| Public catalog | GET /home, /categories, /products, /products/{slug}, /products/search, /banners | none |
| Shopper auth | POST /register, /login, /logout; GET /me | public / shopper token |
| Profile | GET, PUT /profile | shopper |
| Addresses | GET, POST /addresses; PUT, DELETE /addresses/{id} | shopper, own records only |
| Cart | GET /cart; POST /cart/items; PUT, DELETE /cart/items/{id} | guest cart token or shopper |
| Wishlist | GET, POST /wishlist; DELETE /wishlist/{id} | shopper |
| Checkout | POST /coupons/apply, /checkout/quote, /checkout | shopper |
| Orders | GET /orders, /orders/{id}; POST /orders/{id}/cancel | shopper, own orders only |
| Payments | POST /payments/intent, /payments/verify | shopper |
| Webhooks | POST /payments/webhook/{gateway} | gateway signature, no token |

Planned rules: shopper tokens carry a shopper ability and an expiry; admin operations are
never reachable with a shopper token; all list endpoints paginate; all totals are computed
on the server; webhook handling is idempotent.
