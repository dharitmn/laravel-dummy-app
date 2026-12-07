# Architecture

Sections marked **Current** describe code that exists. Sections marked **Target** are the
approved direction and are not built yet. Keep this file in step with the code.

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
| Customer | CRM leads/accounts (not shoppers) |
| Project | CRM projects linked to CRM customers |
| Mobile | Staff mobile app screens (Blade in WebView) and `ApiClient` |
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
  plugins that are not installed.
- Registered plugins: `nativephp/mobile-camera` only (`app/Providers/NativeServiceProvider.php`).
- Native routes go in the root `routes/mobile.php`, which the package loads only on device,
  in tests and under `native:*` commands.

## 2. Target architecture (approved direction)

### Interfaces on one backend

```
 Admin portal (Livewire)   Storefront (Livewire)   Mobile app (NativePHP)
          \                        |                       /
           \                       |              HTTP /api/v1 (Sanctum)
            +--------- Services and Actions (one implementation) ---------+
                                   |
                            Eloquent + MySQL
```

All three interfaces call the same Services. Controllers and Livewire components stay thin.

### New modules (planned)

Follow the existing `app/Modules/<Module>` layout:

| Module | Responsibility |
| --- | --- |
| Catalog | Categories, brands, attributes, products, variants, images, publishing |
| Inventory | Warehouses, stock levels, adjustments, movements, low-stock alerts |
| Account | Shopper accounts, addresses (identity model pending decision D2) |
| Cart | Guest and shopper carts, merge on login, wishlist |
| Checkout | Pricing, tax, shipping, coupons, quote, order placement |
| Order | Order lifecycle, status history, cancellation, returns |
| Payment | Gateway contract and drivers, verification, webhooks, refunds |
| Shipping | Shipping methods, shipments, tracking |
| Marketing | Coupons, discounts, banners, featured products |
| Review | Product reviews and ratings |
| Storefront | Customer-facing website pages |

### Principles

- **Services and Actions** hold business logic. Form Requests validate. API Resources
  shape output. Policies authorize. Enums define statuses.
- **Events and listeners** decouple side effects (notifications, stock alerts).
  **Jobs** run slow or external work (emails, webhook processing, reservation expiry).
- **Database transactions** wrap every operation that changes stock, orders or payments.
- **No new repository classes.** Existing repositories in Customer, Project and User stay
  as they are. New modules use services with Eloquent query scopes.
- **Server-side pricing only.** Totals are recalculated on the server for every quote and
  order. Client-submitted prices are ignored.
- **Independent status machines** for order, payment and shipment.
- **Payments** go through a gateway contract with drivers (Stripe, Razorpay, cash on
  delivery, and a fake driver for tests). Laravel Cashier is not used for order checkout:
  it targets subscriptions and invoices for a billable user and has no Razorpay, cash on
  delivery or guest checkout support.
- **Inventory** is locked with `SELECT ... FOR UPDATE` inside the checkout transaction,
  in a fixed row order to avoid deadlocks. Stock is reserved only while an online payment
  is pending, with an expiry job. Carts never reserve stock.
- **Idempotency:** unique gateway payment IDs, a webhook event ledger with unique event
  IDs, and a checkout idempotency key on orders.
- **Migrations are additive** and must run on MySQL and SQLite.

### Authorization (target)

- Staff: Spatie roles and permissions on `users`, permission names `resource.action`,
  checked in policies and route middleware. Planned roles: super-admin (bypass through a
  single `Gate::before` rule), admin, product-manager, inventory-manager, order-manager,
  support, marketing.
- Shoppers: separate identity (decision D2). Shoppers can only reach their own profile,
  addresses, carts and orders, enforced by ownership policies.
- API tokens: abilities per audience (staff or shopper) and an expiry.

### Mobile app (target)

- Customer shopping app built from native EDGE screens, calling `/api/v1`.
- Offline cart and cached product data in the phone's local SQLite database.
- Connectivity from the `Network` facade. Deep links via the configured scheme and host.
- Push, biometric login and secure token storage after the premium plugin decision (D5).
- The mobile bundle must not carry server secrets or admin-only code (Phase 1 and 7).
