# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Demo catalogue for development: `php artisan db:seed --class=DemoCatalogSeeder`, with optional Pixabay photos through `php artisan catalog:demo-photos` (never in production).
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
- Order administration under `/orders`: search and filters, order page with GST totals, payments, refunds and history; status changes with tracking, cancellation, returns and partial refunds.
- Read-only customer administration under `/admin/customers` (customers who registered on the website or in the app).
- Coupon and home-screen banner administration under `/coupons` and `/banners`; `GET /api/v1/banners` and banners in `GET /api/v1/home`.
- GST tax invoices, numbered `INV-2627-000001` per financial year and issued when an order ships; printable invoice for staff, a time-limited download link for shoppers, invoice endpoints in the shopper and staff APIs, and `php artisan invoices:issue-missing` for orders shipped earlier.
- Commerce cards on the dashboard (orders and sales today, orders to fulfil, awaiting payment, failed refunds).
- Sales and GST report under `/reports/sales` with daily sales, refunds, top products and GST by rate, CSV downloads (daily sales, GST invoice register) and `GET /api/v1/admin/reports/sales`.
- CRM retirement switches `CRM_WEB_ENABLED` and `CRM_API_ENABLED`, with `php artisan crm:backup` and `crm:restore`.
- Store settings for the invoice: store address, invoice number prefix and the SAC code for shipping; `SHOP_TIMEZONE` for dates on pages, invoices and reports.
- Permissions for shoppers, coupons, banners and reports; coupons and banners given to the marketing role, shoppers to order-manager and support.
- Customer storefront website at the site root: home with banners, categories, featured and new products; product listing with search, filters and sorting; category pages; product pages with option picker, SEO tags and structured data.
- Shopper sign-in, registration and password reset on the website (`/login`, `/register`, `/forgot-password`), separate from staff sign-in.
- Website cart (guest carts join the account on sign-in), wishlist, checkout with address book, delivery method, coupon and GST breakdown, cash on delivery and Razorpay online payment.
- Customer account pages: profile, password, addresses, order history, order tracking, cancellation and invoice download.
- Customer shopping app (NativePHP, Android and iOS): onboarding, sign-in and registration, home, categories, search and filters, product pages, cart, wishlist, address book, checkout with Razorpay or cash on delivery, order history with delivery tracking, cancellation and invoices, profile; saved screens stay readable offline; shop links open in the app.
- Delivery tracking (carrier, tracking number and link) in the customer order API.
- Product reviews from customers who received the product, published after staff approval; star ratings on product pages and cards; review endpoints in the customer API; review moderation under `/admin/reviews` for the marketing role (support can read).

### Changed
- The admin's Shoppers screen is now called Customers (`/admin/customers`; old addresses redirect).
- Upgraded to NativePHP Mobile 4.6.1 with PHP `^8.4`; the app boots in WebView mode at `/mobile/dashboard`.
- Dependencies updated within constraints (Laravel 13.39, Livewire 4.4.8, Vite 8.3).
- Mobile login shows the underlying error when `APP_DEBUG` is on.
- API tokens now carry an audience (staff or shopper) and expire (staff 30 days, shopper 60 days).
- Default currency is INR.
- The admin sidebar is grouped into Catalog, Inventory, Sales, Marketing and System sections.
- A coupon that has been used on an order can no longer be deleted; deactivate it instead.
- Role permissions are only ever added by updates; changes made in the roles screen are kept.
- The admin portal moved under `/admin` (sign-in at `/admin/login`); old admin addresses redirect permanently. Catalog screens are now `/admin/products`, `/admin/categories`, ... without `catalog/`.
- Shopper password-reset emails link to the website's `/reset-password` page by default.
- The staff dashboard (web and `GET /api/v1/admin/dashboard`) no longer shows CRM figures or upcoming project deadlines.
- The NativePHP shell starts at the customer app (`NATIVEPHP_START_URL=/app`).

### Fixed
- Mobile app called `127.0.0.1` for the API because the shell overrides `APP_URL`; `MOBILE_API_BASE_URL` is used again.
- Telescope crashed the mobile app (`gethostname()` missing on Android PHP).
- Settings failed to load from the database cache after the first request.
- The dashboard showed CRM figures and project names to staff without CRM access.
- Business rule refusals (for example "out of stock") are no longer written to the error log.

### Removed
- The legacy staff API paths directly under `/api/v1` (staff apps use `/api/v1/admin` since Phase 1).
- The staff mobile app (`/mobile/*` screens) and the staff push-token endpoint `POST /api/v1/admin/profile/fcm-token`. The last version is kept under the Git tag `staff-mobile-app-final`.
- The CRM: customer and project screens, the `/api/v1/admin/customers` and `/api/v1/admin/projects` endpoints, their permissions, and the `CRM_WEB_ENABLED` / `CRM_API_ENABLED` switches. The CRM tables and records are kept; `php artisan crm:backup` and `crm:restore` still work.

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
