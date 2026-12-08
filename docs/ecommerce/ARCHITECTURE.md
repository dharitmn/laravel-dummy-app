# Architecture

Sections marked **Current** describe code that exists. Sections marked **Target** are the
approved direction (see `DECISIONS.md`) and are not built yet. Keep this file in step with
the code.

## 1. Current architecture

### Module layout

All feature code lives in `app/Modules/<Module>/`:

```
app/Modules/<Module>/
  Enums/                     status enums
  Http/Controllers/Web/      admin Blade + Livewire pages (guard web)
  Http/Controllers/Storefront/  customer website pages (guard customer, Phase 6)
  Http/Controllers/Api/      JSON API (Sanctum tokens)
  Http/Requests/             Form Requests
  Http/Resources/            API Resources
  Models/
  Policies/
  Repositories/              present in older modules only
  Services/                  business logic
  Support/                   small value objects and helpers (optional)
  routes/web.php, storefront.php, api.php, customer-api.php, mobile.php
```

`app/Providers/ModuleServiceProvider.php` loads each module's route files from an
**explicit list** of module names and registers policies. Filesystem globbing is avoided
because `glob()` fails inside the NativePHP runtime on Android. Route files (A11):

| File | Meaning | Mounted at | Route names |
| --- | --- | --- | --- |
| `routes/web.php` | admin Blade/Livewire pages (`auth:web`) | `/admin` (since Phase 6, D10) | as written, unchanged by the prefix |
| `routes/storefront.php` | customer website pages, middleware `web` (`auth:customer` for account pages) | site root (Phase 6, D10) | `shop.*` |
| `routes/mobile.php` | staff mobile Blade screens | as written | `mobile.*` |
| `routes/api.php` | staff API | `/api/v1/admin` (the legacy `/api/v1` mount was removed in Phase 4.1) | `api.admin.*` |
| `routes/customer-api.php` | shopper API | `/api/v1` | `api.shop.*` |

The provider adds the prefix, the name prefix and the `api` middleware group; API route
files must not add `api/v1` themselves, and admin route files must not add `admin`.

The root `routes/web.php` holds only `/admin` (staff to the dashboard, guests to
`/admin/login`) and the permanent redirects from pre-Phase 6 admin bookmarks
(`/dashboard`, `/orders/...`, `/catalog/products` → `/admin/products`, ...). The storefront
home `/` is in `Catalog/routes/storefront.php`. All admin paths in the table below are under
`/admin` since Phase 6.

| Module | Responsibility |
| --- | --- |
| Account | `ShopperAccount` model, shopper registration and token login API (Phase 1); profile, password change and reset, address book with GST state codes (Phase 4); read-only shopper admin screens under `/shoppers` (Phase 5); `ShopperAuthService` (registration, credentials, password reset, profile and password change for API and website), storefront sign-in, registration, password reset and `/account` pages (Phase 6) |
| Cart | Guest and shopper carts priced from the live catalog, guest token, merge on login (Phase 4, A19); `StorefrontCart` (the website's cart: the shopper's, or a guest token kept in the session, merged on sign-in) and the `/cart` page (Phase 6) |
| Wishlist | Shopper wishlist (Phase 4); `/wishlist` page (Phase 6) |
| Review | Product reviews (Phase 6, D11, A21): `ReviewService` (eligibility, submit, moderation, published list, average), customer API, product page section, admin moderation under `/reviews` |
| Shipping | Shipping methods with soft delete, `ShippingProvider` contract with the flat-rate driver, admin screens under `/shipping-methods` (Phase 4) |
| Marketing | Coupons and coupon usage (`CouponService`, Phase 4, A18); coupon and banner admin screens under `/coupons` and `/banners`, `BannerService` and the public banners API (Phase 5, A20) |
| Checkout | `TaxService` (GST), `PricingService` (quote), `OrderPlacementService` (idempotent order placement with stock locking) (Phase 4, A18); `/checkout` page and order confirmation (Phase 6) |
| Order | Orders, items, address snapshots, status history, shipments, `OrderLifecycleService` (fulfilment, cancellation, returns), shopper and staff order APIs, order notifications (Phase 4, A16); order admin screens under `/orders`, `OrderSearch`, shared order form requests, GST invoices (`InvoiceService`, issued when an order ships, D8) (Phase 5); `/account/orders` pages with cancel and invoice download (Phase 6) |
| Payment | `PaymentGateway` contract with Razorpay and fake drivers, `PaymentService` (intent, verify, webhooks, expiry, orphan refunds), `RefundService`, webhook ledger and job (Phase 4, A17); website payment page that opens Razorpay Checkout and posts the result back for server-side verification (Phase 6) |
| Auth | Staff web login, password reset, email verification, staff API token login, failed-login activity log |
| Catalog | HSN codes and GST rates, category tree, brands, attributes and values, products, variants, images, publish workflow; admin screens under `/admin/products`, `/admin/categories`, ... (Phase 2, rules in A13; the `catalog/` URL segment was dropped in Phase 6, route names keep `catalog.`); storefront home, listing, category and product pages (Phase 6) |
| Inventory | Default warehouse, stock per variant and warehouse, `StockService` (locked adjustments, stock counts, append-only ledger, low-stock alerts), admin screens under `/inventory` (Phase 3, rules in A15) |
| User | Staff user management, staff profile, push token storage |
| RolePermission | Roles and permissions (Spatie), `StaffRole` enum, protected `super-admin` and `admin` roles |
| Settings | Typed key/value settings, cached as a plain array (`SettingsService`, A14) |
| Notification | Database + mail notifications, header bell, API |
| Dashboard | CRM statistics, recent activity, upcoming deadlines; CRM numbers only for users with CRM permissions and while the CRM switch for that interface is on, a catalog card for catalog users, low and out-of-stock counts for inventory users (web only), commerce cards for order users (Phase 5) |
| Report | `SalesReportService`: today's commerce numbers, the sales and GST report for a date range, the GST invoice register; admin screen `/reports/sales` with CSV downloads and `GET /api/v1/admin/reports/sales` (Phase 5) |
| Customer | CRM leads/accounts (not shoppers). Being retired (D1): routes behind the `crm` switch; `CrmArchiveService` with `crm:backup` and `crm:restore` (Phase 5) |
| Project | CRM projects linked to CRM customers. Routes behind the `crm` switch (D1) |
| Mobile | Staff mobile app screens (Blade in WebView) and `ApiClient`. To be replaced (D4) |
| Shared | `ApiResponses` trait, `HasUuid` trait, `BaseRepository`, `TokenAudience` enum, `EnsureTokenAudience` middleware (alias `audience`), `Support\Money` (₹ with Indian digit grouping, percentages), `Exceptions\BusinessRuleViolation` (base of every module's rule errors: catalog, inventory, cart, coupon, checkout, order, payment; not written to the error log, K34), `EnsureCrmEnabled` middleware (alias `crm`, Phase 5) |

Other application code: `app/Livewire/` (CustomersTable, ProjectsTable, UsersTable,
NotificationBell, Catalog/ProductsTable, Catalog/BrandsTable, Catalog/HsnCodesTable,
Inventory/StockLevelsTable, Inventory/StockMovementsTable, Sales/OrdersTable,
Sales/ShoppersTable,
Mobile/ProfileForm, Mobile/DeviceSettings), `app/Models/User.php`,
`app/NativeComponents/Home.php` (parked native screen).

### Request flow

- **Web portal:** session guard `web` → module Web controller or Livewire component →
  Service → Eloquent. Authorization via policies and `permission:` route middleware.
- **Staff API:** `/api/v1/admin/*`, `auth:sanctum` + `audience:staff` → module Api
  controller → same Service → API Resource wrapped in the `ApiResponses` envelope.
- **Shopper API:** `/api/v1/*`, `auth:sanctum` + `audience:shopper` where login is needed.
- **Storefront website (Phase 6):** session guard `customer` → module Storefront controller
  → the same Service and API Resource the shopper API uses (resolved to an array for the
  Blade view). Account, wishlist and checkout pages need `auth:customer`; under that
  middleware `$request->user()` is the shopper, so the API form requests work unchanged.
  Business-rule refusals come back as an error toast and `back()`. Where logic lived in an
  API controller it was moved into the service or resource first (for example
  `PricingService::shippingOptions()`, `PaymentService::outcomeMessage()`,
  `InvoiceResource::downloadUrl()`), so the website and the app cannot drift apart.
- **One rule set for web and API (Phase 5):** where an admin screen and the staff API do
  the same thing, they share the form request (for example
  `Order/Http/Requests/RefundOrderRequest`, `Report/Http/Requests/SalesReportRequest`) and
  the list query (`OrderSearch`), so validation and authorization are written once.
- **Dates:** stored in UTC. Pages, invoices, reports and coupon or banner date inputs use
  `config('shop.timezone')` (`SHOP_TIMEZONE`, default `Asia/Kolkata`); report days are whole
  days in that time zone.
- **Staff mobile app:** the NativePHP shell runs a full copy of this Laravel app on the
  phone with its own SQLite database. Screens under `/mobile/*` are Blade pages in a
  WebView. Data comes from the central server's staff API (`/api/v1/admin`) through
  `App\Modules\Mobile\Support\ApiClient` over HTTP, using the token kept in the on-device
  session.

### Authentication and authorization (since Phase 1)

| | Staff | Shoppers |
| --- | --- | --- |
| Model, table | `App\Models\User`, `users` | `App\Modules\Account\Models\ShopperAccount`, `shopper_accounts` |
| Web guard | `web` (session), sign-in at `/admin/login` | `customer` (session, storefront website since Phase 6), sign-in at `/login` |
| Password broker | `users` → `password_reset_tokens` | `shopper_accounts` → `shopper_password_reset_tokens` |
| API token ability, lifetime | `staff`, 30 days | `shopper`, 60 days |
| API route guard | `auth:sanctum` + `audience:staff` | `auth:sanctum` + `audience:shopper` |
| Authorization | Spatie roles and permissions, policies | ownership (no roles) |

- `audience` checks the account model and the token ability together (A9).
- Token lifetimes: `config/auth.php` `api_tokens`. Expired tokens are pruned daily
  (`routes/console.php`).
- Staff roles (`StaffRole` enum): super-admin and admin (all permissions), manager, staff,
  product-manager, inventory-manager, order-manager, support, marketing. Only a
  super-admin grants super-admin or manages super-admin users (A10). First super-admin:
  `php artisan staff:grant-super-admin {email}`.
- Staff may update only projects assigned to them (`ProjectPolicy`).
- Rate limiters (`AppServiceProvider`): `api`, `login` (per email and IP), `register`
  (per IP), `catalog`, `webhooks`, `coupon`, `password-reset`.
- Guests are sent to the sign-in page of the area they asked for (`/admin/login` or
  `/login`). Signing out of the shop leaves a staff session in the same browser untouched,
  and a shopper session never opens an admin page.
- India store settings (currency, seller GSTIN and state, GST and cash-on-delivery rules)
  live in `settings`; GST state codes in `config/india.php`.

### Frontend

- Tailwind CSS 4 via Vite. No JavaScript framework beyond what Livewire ships.
- Admin layout `resources/views/components/app-layout.blade.php`: sidebar with
  permission-gated links grouped in `x-nav-group` sections (Catalog, Inventory, Sales, Marketing, CRM,
  System; the CRM section is hidden when `crm.web_enabled` is false; a section
  shows only when the user can see one of its links), light/dark theme toggled by a `dark`
  class saved in `localStorage`.
- Blade components: button, input, select, textarea, checkbox, label, badge, card,
  toast, empty-state, nav-link, nav-group, input-error.
- Catalog screens are plain forms posted to Web controllers, with Livewire for the list
  tables. Admin checkbox fields send a hidden `0` first, so an unticked box is `false`.
  Business-rule refusals (`CatalogRuleViolation`, `InventoryRuleViolation`, both extending
  `BusinessRuleViolation`) come back as an error toast with the form input kept.
- Inventory screens follow the same pattern: stock levels and movement history are Livewire
  tables; the variant stock page posts adjustment and threshold forms (Alpine hides the
  reason field for stock counts).
- Sales screens (Phase 5): orders and shoppers are Livewire tables; the order page posts
  status, cancel, return and refund forms (the refund form carries a key generated when the
  page was rendered, so a double submit refunds once). Coupon and banner screens are plain
  resource forms. The printable invoice (`invoices/show.blade.php`) is a standalone HTML page
  with inline styles, so it prints without the app layout or Vite assets.
- Storefront (Phase 6): layout `components/shop-layout.blade.php` (title, meta description,
  canonical and `noindex` slots, header category menu and cart count from a view composer
  in `AppServiceProvider`, no admin links), components `shop-price` (₹, MRP struck
  through, % off), `shop-product-card`, `shop-account` (account menu), `shop-auth-card`,
  `shop-order-status`; views in `resources/views/shop/`. Pages are server-rendered Blade
  forms; Alpine (shipped with Livewire) only switches variants and images on the product
  page. Product pages carry a canonical link, Open Graph tags and schema.org `Product`
  JSON-LD (Offer or AggregateOffer in INR, `aggregateRating` once a product has approved
  reviews). Filtered and search listings are `noindex`.
- New Tailwind classes in Blade files need `npm run build` before they appear.
- Livewire tables keep search and filters in the URL (`#[Url]`) and paginate server-side.

### Mobile (NativePHP 4.6.1)

- Boot mode `NATIVEPHP_BOOT_MODE=web`: the shell opens `NATIVEPHP_START_URL`
  (`/mobile/dashboard`) in a WebView.
- Native EDGE elements available in core: ActivityIndicator, BottomBar, BottomNav,
  BottomSheet, Button, Canvas, Column, Divider, Fab, GestureArea, Icon, Image, LazyGrid,
  Pressable, Refreshable, Row, ScrollView, SearchItem, SideNav, Spacer, Stack, Text,
  TextInput, Toggle, TopBar and related items.
- The `<webview>` element accepts inline HTML only, not a URL.
- Core facades: Biometrics, Browser, Camera, Device, Dialog, File, Geolocation, Haptics,
  Microphone, MobileWallet, Network, PushNotifications, Scanner, SecureStorage, Share, System.
  Biometrics, PushNotifications (Firebase), Geolocation and SecureStorage need premium
  plugins that are not installed (purchase deferred, D5).
- Registered plugins: `nativephp/mobile-camera` only (`app/Providers/NativeServiceProvider.php`).
- Native routes go in the root `routes/mobile.php`, which the package loads only on device,
  in tests and under `native:*` commands.

## 2. Target architecture (approved)

### Interfaces on one backend

```
 Admin portal          Storefront website         Customer mobile app
 (Livewire, guard web) (Blade, guard customer)     (NativePHP, Sanctum 'shopper' token)
          \                     |                         /
           \                    |                HTTP /api/v1
            +------- Services and Actions (one implementation) -------+
                                |
                         Eloquent + MySQL
```

All three interfaces call the same Services. Controllers and Livewire components stay thin.

### New modules

Follow the existing `app/Modules/<Module>` layout:

| Module | Responsibility |
| --- | --- |
| Account, Catalog, Inventory, Cart, Wishlist, Checkout, Order, Payment, Shipping, Marketing, Report, Review | Built (Phases 1–6, see section 1). Still to come on them: courier integrations (Shipping, later) |

The storefront website is not a module of its own: each module serves its customer pages
from `Http/Controllers/Storefront` and `routes/storefront.php` (Phase 6).

### Identity and separation (D2) — built in Phase 1, see section 1

| Audience | Model and table | Web guard | API token | Authorization |
| --- | --- | --- | --- | --- |
| Admin and staff | `User`, `users` | `web` (session) | Sanctum, ability `staff`, expiry | Spatie roles and permissions, policies |
| Shoppers | `ShopperAccount`, `shopper_accounts` | `customer` (session) | Sanctum, ability `shopper`, expiry | Ownership policies, no roles |

- Staff API: `/api/v1/admin/*`, middleware `auth:sanctum` plus `audience:staff` (A9).
- Customer API: `/api/v1/*`, middleware `auth:sanctum` plus `audience:shopper` where
  login is needed.
- Separate password brokers and reset tables. A session on one guard grants nothing on
  the other.
- Staff roles exist since Phase 1 (super-admin as an all-permissions role, A10). Each
  later phase adds its module's permissions in `resource.action` form and grants them to
  the matching commerce role, additively (D7): a seeder constant pair plus one migration
  that calls `RolePermissionSeeder::grant()`. Phase 2 did this for the catalog, Phase 3 for
  inventory, Phase 4 for shipping methods, orders and refunds (A16), Phase 5 for shoppers,
  coupons, banners and reports (A20), Phase 6 for reviews (A21).

### Payments (D3, A17) — built in Phase 4

```
PaymentController (intent, verify) -> PaymentService -> PaymentGatewayManager -> RazorpayGateway | FakeGateway
                                                                                 (StripeGateway later)
PaymentWebhookController -> verify signature -> payment_webhook_events (unique event id)
                         -> ProcessPaymentWebhook job -> PaymentService::processWebhook -> apply()
Scheduler: orders:expire-unpaid (every 5 min) -> PaymentService::expireOverdue
OrderLifecycleService / staff refunds -> RefundService -> gateway refund (idempotency key)
```

- The server creates the gateway order for the exact payable amount. The client never
  sends an amount.
- Razorpay amounts are sent in paise; stored amounts stay in rupees as `decimal(12,2)`.
- Payment status changes only after server-side signature verification plus a gateway
  read, or a verified webhook. Duplicate webhooks are ignored by the unique event ledger.
- Cash on delivery is not a driver: the order's `payment_method` is `cod`, and a `cod`
  payment row is written when the order is delivered (A16).
- Refunds go through the payment's own driver and are recorded in `refunds`.

### Tax (D6)

`TaxService` in the Checkout module:

1. Look up each line's GST rate from the product's HSN code.
2. Work out the taxable value, treating prices as tax-inclusive or exclusive per
   `tax.prices_include_gst`.
3. Compare the shipping address `state_code` with `store.state_code`: if equal, split into
   CGST and SGST at half the rate each; otherwise apply IGST.
4. Work in integer paise; CGST and SGST are always equal, and rounding goes into the
   taxable value. Store all values on the order item (A18).
5. Shipping: GST at `tax.shipping_gst_rate` is added on top of the charge when that setting
   is filled; the same place-of-supply rule applies.

No rate or charge is written in code; all come from `hsn_codes`, `settings` and
`shipping_methods`.

### Inventory (A7, D6)

- One default warehouse at launch; all stock tables are keyed by warehouse (built in
  Phase 3, A15). Since Phase 4, `StockService::reserve`, `release`, `sell` and `restock`
  change several variants for one order: they lock the `inventories` rows with
  `FOR UPDATE` in ascending variant order inside the order transaction, check every line
  before changing any, then write the changes and one `stock_movements` row per variant.
- Online payments reserve stock while pending; `orders:expire-unpaid` releases expired
  reservations. Cash on delivery orders sell the stock when placed. Cancellations and
  returns put stock back through `restock`. Carts never reserve.

### CRM retirement (D1)

Built in Phase 5 (A20 refines D1):

- `config/crm.php` flags `web_enabled` (`CRM_WEB_ENABLED`) and `api_enabled`
  (`CRM_API_ENABLED`), both default `true`.
- The routes stay registered (so `route()` calls keep working and `route:cache` is
  unaffected); middleware `crm:web` / `crm:api` (`EnsureCrmEnabled`) answers 404 when the
  flag is off. `CustomersTable` and `ProjectsTable` also refuse to boot, so Livewire
  update requests cannot reach them.
- With the web flag off the sidebar hides the CRM group and the dashboard leaves out CRM
  numbers and deadlines; the staff API dashboard follows the API flag.
- Before switching off: `php artisan crm:backup {folder outside the app}` writes customers,
  projects and their activity-log and notification rows to one JSON file and prints its
  SHA-256. `crm:restore {file}` inserts rows that are missing. Tables and data are never
  removed; rollback is setting the flag back to `true`.
- Web retirement is the owner's switch after deploying Phase 5; API retirement comes with
  the staff app replacement (Phase 7).

### Mobile app (D4, D5)

- The customer app replaces the staff app in Phase 7. Before removal, the staff app is
  tagged `staff-mobile-app-final` in Git.
- Screens are built from native EDGE elements and call `/api/v1` with a `shopper` token.
- Offline cart view and cached product data live in the phone's local SQLite database.
- Connectivity from the `Network` facade. Deep links via `deeplink_scheme`,
  `deeplink_host` and `deeplink_paths` in `config/nativephp.php`.
- Interim token storage is the on-device session. Secure storage is a release gate for
  Phase 8 (D5). Push and biometrics follow after licensing.
- The mobile bundle must not carry server secrets: payment keys, mail and Redis
  passwords are added to `cleanup_env_keys` (Phase 1).

### Principles

- **Services and Actions** hold business logic. Form Requests validate. API Resources
  shape output. Policies authorize. Enums define statuses.
- **Events and listeners** decouple side effects (notifications, stock alerts).
  **Jobs** run slow or external work (emails, webhook processing, reservation expiry).
- **Database transactions** wrap every change to stock, orders or payments.
- **No new repository classes.** Existing repositories stay; new modules use services
  with Eloquent query scopes.
- **Server-side pricing, tax and totals only.**
- **Independent status machines** for order, payment and shipment.
- **Migrations are additive** and run on MySQL and SQLite.
