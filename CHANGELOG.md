# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Project continuity documentation: `CLAUDE.md` and `docs/ecommerce/` (overview, architecture, database schema, API, status, decisions, known issues, next steps).
- Laravel Telescope for local development (never registered inside the mobile app).
- Shopper accounts with their own login: `POST /api/v1/register`, `/login`, `/logout`, `GET /api/v1/me`.
- Staff API under `/api/v1/admin`.
- Staff roles super-admin, product-manager, inventory-manager, order-manager, support, marketing; `php artisan staff:grant-super-admin`.
- Store settings for India: INR, seller GSTIN and GST state, GST and cash-on-delivery options.
- MySQL test suite (`composer test-mysql`).
- Catalog administration under `/catalog`: HSN codes with GST rates, categories, brands, attributes, products with variants, images and a publish workflow.
- Catalog permissions, given to the product-manager role.
- Inventory under `/inventory`: stock levels per variant, stock adjustments with a reason, stock counts, low-stock thresholds and a permanent stock movement history.
- Low-stock alerts (in-app and email) to staff who can adjust stock; a store-wide low-stock threshold setting.
- Stock column on the product page and low and out-of-stock counts on the dashboard.
- Inventory permissions, given to the inventory-manager role (and view-only to product managers).
- Shopper API: profile, password change and reset, address book, product catalog and search, guest and shopper cart, wishlist, coupons, checkout quote with GST, order placement, order history and cancellation.
- Online payments through Razorpay with server-side verification, webhooks, automatic refunds of late payments and expiry of unpaid orders; cash on delivery.
- Shipping methods administration under `/shipping-methods`.
- Staff order API under `/api/v1/admin/orders`: status updates with tracking, cancellation, returns and refunds; order email updates for shoppers.
- Order and refund permissions, given to the order-manager role (and view-only to support).

### Changed
- Upgraded to NativePHP Mobile 4.6.1 with PHP `^8.4`; the app boots in WebView mode at `/mobile/dashboard`.
- Dependencies updated within constraints (Laravel 13.39, Livewire 4.4.8, Vite 8.3).
- Mobile login shows the underlying error when `APP_DEBUG` is on.
- API tokens now carry an audience (staff or shopper) and expire (staff 30 days, shopper 60 days).
- Default currency is INR.
- The admin sidebar is grouped into Catalog, Inventory, Sales, CRM and System sections.
- Role permissions are only ever added by updates; changes made in the roles screen are kept.

### Fixed
- Mobile app called `127.0.0.1` for the API because the shell overrides `APP_URL`; `MOBILE_API_BASE_URL` is used again.
- Telescope crashed the mobile app (`gethostname()` missing on Android PHP).
- Settings failed to load from the database cache after the first request.
- The dashboard showed CRM figures and project names to staff without CRM access.

### Removed
- The legacy staff API paths directly under `/api/v1` (staff apps use `/api/v1/admin` since Phase 1).

## [1.1.0] - 2026-08-11

### Added
- Mobile create screens for customers and projects, with quick-action buttons on the mobile dashboard and list screens (permission-gated).
- `POST /api/v1/profile/fcm-token` endpoint for storing device push tokens.
- Project API accepts customer/assignee **UUIDs** (`customer`, `assignee`) alongside internal ids.
- README: "Android Debug Build" section with Gradle troubleshooting and the `adb shell pm clear` update step.

### Changed
- **Mobile app now shares the web database**: all mobile screens consume the central `/api/v1` API with a Sanctum device token (`MOBILE_API_BASE_URL`, baked into the APK at build time) instead of the on-device SQLite database. The device database now only holds sessions/cache.
- Mobile login exchanges credentials for an API token and caches the user's permissions for UI gating.
- Browser previews of `/mobile/*` use `MOBILE_API_INTERNAL_URL` to avoid re-entrant requests through the ngrok tunnel (free-tier tunnels deadlock on loopback calls).

### Fixed
- `Route [login] not defined` on Android: the embedded PHP runtime fails on `glob()`, so module routes are now loaded from an explicit module list.
- Mobile platform detection uses the `NATIVEPHP_PLATFORM` env var injected by the shell instead of an FFI call that can fail during boot.
- `URL::forceScheme('https')` (added for ngrok) is skipped inside the NativePHP shell, which serves over `http://127.0.0.1`.
- Baseline data (roles, permissions, settings, admin user) seeds via migration so first boot on a device produces a usable app.
- Vite assets rebuilt to include mobile-only Tailwind classes (bottom tab bar layout).

## [1.0.0] - 2026-08-05

### Added
- Laravel 13 modular architecture: Auth, Dashboard, User, RolePermission, Customer, Project, Notification, Settings and Mobile modules, each with controllers (Web/Api), service, repository, form requests, policies, resources and routes.
- Web portal (Blade + Livewire 3 + Tailwind 4): dashboard, CRUD for users/roles/customers/projects, notifications, settings, profile with avatar upload, light/dark mode, search/filter/pagination tables.
- REST API under `/api/v1` with Sanctum device-token auth, standardized JSON envelope (`success`, `message`, `data`, `meta`, `errors`) and UUID resource identifiers.
- Role-based access control (spatie/laravel-permission) with `resource.action` permissions; roles: admin, manager, staff.
- Activity logging (spatie/laravel-activitylog) for CRUD, auth events and settings changes.
- Database notifications with project-assignment notification (mail + database, queued).
- NativePHP Mobile app (Android): login, dashboard, customers, projects, notifications, profile, settings; camera avatar capture, geolocation, biometric app-lock, push enrollment.
- MySQL schema with UUIDs, soft deletes, foreign keys, indexes; factories and seeders (roles, settings, admin/manager users, demo data).
- Test suite: web/API auth, customer & project CRUD + policies, validation, UUID binding, notifications, settings service.
- Stripe-ready billing via Laravel Cashier (keys pending).

[Unreleased]: https://github.com/your-org/dummy/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/your-org/dummy/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/your-org/dummy/releases/tag/v1.0.0
