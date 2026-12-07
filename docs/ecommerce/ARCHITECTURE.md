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
  Http/Controllers/Web/      Blade + Livewire pages (session auth)
  Http/Controllers/Api/      JSON API (Sanctum tokens)
  Http/Requests/             Form Requests
  Http/Resources/            API Resources
  Models/
  Policies/
  Repositories/              present in older modules only
  Services/                  business logic
  routes/web.php, api.php, mobile.php
```

`app/Providers/ModuleServiceProvider.php` loads each module's route files from an
**explicit list** of module names and registers policies. Filesystem globbing is avoided
because `glob()` fails inside the NativePHP runtime on Android.

| Module | Responsibility |
| --- | --- |
| Auth | Web login, password reset, email verification, API token login, failed-login activity log |
| User | Staff user management, staff profile, push token storage |
| RolePermission | Roles and permissions (Spatie), protected `admin` role |
| Settings | Typed key/value settings with caching (`SettingsService`) |
| Notification | Database + mail notifications, header bell, API |
| Dashboard | CRM statistics, recent activity, upcoming deadlines |
| Customer | CRM leads/accounts (not shoppers). To be retired (D1) |
| Project | CRM projects linked to CRM customers. To be retired (D1) |
| Mobile | Staff mobile app screens (Blade in WebView) and `ApiClient`. To be replaced (D4) |
| Shared | `ApiResponses` trait, `HasUuid` trait, `BaseRepository` |

Other application code: `app/Livewire/` (CustomersTable, ProjectsTable, UsersTable,
NotificationBell, Mobile/ProfileForm, Mobile/DeviceSettings), `app/Models/User.php`,
`app/NativeComponents/Home.php` (parked native screen).

### Request flow

- **Web portal:** session guard `web` → module Web controller or Livewire component →
  Service → Eloquent. Authorization via policies and `permission:` route middleware.
- **API:** `auth:sanctum` bearer token → module Api controller → same Service →
  API Resource wrapped in the `ApiResponses` envelope.
- **Staff mobile app:** the NativePHP shell runs a full copy of this Laravel app on the
  phone with its own SQLite database. Screens under `/mobile/*` are Blade pages in a
  WebView. Data comes from the central server through `App\Modules\Mobile\Support\ApiClient`
  over HTTP, using the token kept in the on-device session.

### Authentication and authorization

- One guard: `web` (session), provider `users`.
- Sanctum tokens: no abilities, no expiry (`config/sanctum.php` expiration `null`).
- Roles: `admin` (all permissions), `manager`, `staff`. Permissions use `resource.action`.
- Staff may update only projects assigned to them (`ProjectPolicy`).
- Rate limiters: `api` and `login` (`AppServiceProvider`).

### Frontend

- Tailwind CSS 4 via Vite. No JavaScript framework beyond what Livewire ships.
- Admin layout `resources/views/components/app-layout.blade.php`: sidebar with
  permission-gated links, light/dark theme toggled by a `dark` class saved in
  `localStorage`.
- Blade components: button, input, select, textarea, checkbox, label, badge, card,
  toast, empty-state, nav-link, input-error.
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
 (Livewire, guard web) (Livewire, guard customer)  (NativePHP, Sanctum 'shopper' token)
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
| Account | `ShopperAccount` model, `customer` guard, registration, login, profile, addresses |
| Catalog | HSN codes, categories, brands, attributes, products, variants, images, publishing |
| Inventory | Warehouses, stock levels, adjustments, movements, low-stock alerts |
| Cart | Guest and shopper carts, merge on login, wishlist |
| Checkout | Pricing, GST tax service, shipping charges, coupons, quote, order placement |
| Order | Order lifecycle, status history, cancellation, returns, tax invoices |
| Payment | Gateway contract and drivers, verification, webhooks, refunds |
| Shipping | Shipping methods, `ShippingProvider` contract, shipments, tracking |
| Marketing | Coupons, discounts, banners, featured products |
| Review | Product reviews and ratings |
| Storefront | Customer-facing website pages and layout |

### Identity and separation (D2)

| Audience | Model and table | Web guard | API token | Authorization |
| --- | --- | --- | --- | --- |
| Admin and staff | `User`, `users` | `web` (session) | Sanctum, ability `staff`, expiry | Spatie roles and permissions, policies |
| Shoppers | `ShopperAccount`, `shopper_accounts` | `customer` (session) | Sanctum, ability `shopper`, expiry | Ownership policies, no roles |

- Staff API: `/api/v1/admin/*`, middleware `auth:sanctum` plus `abilities:staff`.
- Customer API: `/api/v1/*`, middleware `auth:sanctum` plus `abilities:shopper` where
  login is needed.
- Separate password brokers and reset tables. A session on one guard grants nothing on
  the other.
- Planned staff roles: super-admin (bypass through a single `Gate::before` rule), admin,
  product-manager, inventory-manager, order-manager, support, marketing. Permissions are
  added module by module in `resource.action` form.

### Payments (D3)

```
CheckoutService -> PaymentGateway contract -> RazorpayGateway | CashOnDeliveryGateway | FakeGateway
                                              (StripeGateway later)
Webhook controller -> verify signature -> record event (unique event id) -> job -> PaymentService
```

- The server creates the gateway order for the exact payable amount. The client never
  sends an amount.
- Razorpay amounts are sent in paise; stored amounts stay in rupees as `decimal(12,2)`.
- Payment status changes only after server-side signature verification or a verified
  webhook. Duplicate webhooks are ignored by the unique event ledger.
- Refunds go through the gateway driver and are recorded in `refunds`.

### Tax (D6)

`TaxService` in the Checkout module:

1. Look up each line's GST rate from the product's HSN code.
2. Work out the taxable value, treating prices as tax-inclusive or exclusive per
   `tax.prices_include_gst`.
3. Compare the shipping address `state_code` with `store.state_code`: if equal, split into
   CGST and SGST at half the rate each; otherwise apply IGST.
4. Round each amount to two decimals per line, and store all values on the order item.

No rate or charge is written in code; all come from `hsn_codes`, `settings` and
`shipping_methods`.

### Inventory (A7, D6)

- One default warehouse at launch; all stock tables are keyed by warehouse.
- Checkout locks the relevant `inventories` rows with `FOR UPDATE` in ascending ID order
  inside the order transaction, checks `on_hand - reserved`, then writes the change and a
  `stock_movements` row.
- Online payments reserve stock while pending; a scheduled job releases expired
  reservations. Cash on delivery orders deduct stock at confirmation. Carts never reserve.

### CRM retirement (D1)

- Configuration flags `crm.web_enabled` and `crm.api_enabled` (default `true`).
  `ModuleServiceProvider` skips the Customer and Project routes, and the layout hides
  their links and dashboard widgets, when the matching flag is `false`.
- Tables and data are never removed. Rollback is switching the flag back on.
- Web retirement happens at the end of Phase 5; API retirement in Phase 7 with the staff app.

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
