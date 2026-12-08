# CLAUDE.md — Project instructions

This file is loaded automatically by Claude Code at the start of every session.
It is the single entry point for any Claude account, machine or developer.
Everything needed to continue this project lives in this repository. Do not rely
on previous Claude conversations or on account-specific memory.

## 1. What this project is

An existing Laravel 13 application (an internal CRM portal with a NativePHP staff
mobile app) that is being transformed, in phases, into an e-commerce platform:

- **Admin web portal** — Livewire 4 + Blade (evolves the existing portal).
- **Customer storefront website** — Livewire 4 + Blade.
- **Customer mobile app** — NativePHP Mobile v4.
- **One Laravel backend** shared by all three, with a versioned REST API at `/api/v1`.

Approved direction (details in `docs/ecommerce/DECISIONS.md`): Indian market, INR, GST
(CGST + SGST or IGST) with configurable HSN rates; Razorpay and cash on delivery; shoppers
in `shopper_accounts` with their own `customer` guard, staff in `users`; the CRM is retired
with its data preserved; the staff mobile app is replaced by a customer app; GST invoices
are issued when an order ships, and credit notes are out of scope (D9: never build them
unless the owner asks). Never hardcode tax rates, shipping charges or credentials.

## 2. Start of every session (mandatory)

Read these before writing any code, in this order:

1. `docs/ecommerce/NEXT_STEPS.md` — the exact task to do next.
2. `docs/ecommerce/IMPLEMENTATION_STATUS.md` — what is done and what is not.
3. `docs/ecommerce/DECISIONS.md` — approved and pending decisions. Never act on a
   decision whose status is not **Approved**.
4. `docs/ecommerce/KNOWN_ISSUES.md` — traps that have already cost time.
5. The topic docs your task touches: `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`,
   `API_DOCUMENTATION.md` (all in `docs/ecommerce/`).

Then run `git status` and `git log --oneline -10` and confirm the repository
matches what `IMPLEMENTATION_STATUS.md` says. If they disagree, the code is the
truth: fix the docs first and say so.

## 3. End of every session (mandatory)

Before ending a development session:

1. Update `docs/ecommerce/IMPLEMENTATION_STATUS.md` (tick what is done, with dates).
2. Rewrite `docs/ecommerce/NEXT_STEPS.md` so the next session can start immediately.
3. Add an entry to `docs/ecommerce/CHANGELOG.md`.
4. Record any new decision in `DECISIONS.md` and any new limitation in `KNOWN_ISSUES.md`.
5. Update `ARCHITECTURE.md`, `DATABASE_SCHEMA.md` or `API_DOCUMENTATION.md` if the
   code they describe changed. Documentation must match the source code.
6. Run the test suite. Commit code and documentation together.

## 4. Mandatory development rules

1. Do not create a new Laravel project. Work in this codebase.
2. Do not replace Laravel with Node.js, Next.js or React Native.
3. Do not remove packages without a documented justification in `DECISIONS.md`.
4. Do not delete or rewrite migrations or tables without a documented migration plan.
   Schema changes are **additive** until a decision says otherwise.
5. Do not assume database structures, package APIs or NativePHP features exist:
   inspect the code in `app/`, `database/` and `vendor/` first.
6. Follow existing conventions (see `ARCHITECTURE.md`).
7. Use Laravel 13 compatible APIs.
8. Verify NativePHP v4 support in `vendor/nativephp/mobile` before using a mobile feature.
9. Admin, storefront and mobile must call the same backend services. No duplicated
   business logic in controllers or Livewire components.
10. Write automated tests for important business logic. Use fake payment gateways;
    never make real payments in tests.
11. Never hardcode credentials. Never commit `.env`, `auth.json`,
    `google-services.json` or `GoogleService-Info.plist`.
12. Never trust client-side prices, totals or payment confirmations.
13. Do not break working functionality without an approved migration strategy.
14. Do not mark incomplete work as implemented.
15. No destructive production changes. No force pushes to shared branches.
16. Work incrementally: one milestone at a time, tested and documented.
17. Ask the project owner before decisions listed as **Pending** in `DECISIONS.md`.

## 5. Conventions in one screen

- Feature code lives in `app/Modules/<Module>/` with `Http/Controllers/{Web,Api}`,
  `Http/Requests`, `Http/Resources`, `Models`, `Policies`, `Services`, `Enums`, `routes/`.
- Module routes are registered by an explicit list in
  `app/Providers/ModuleServiceProvider.php` (no filesystem globbing: it fails on device).
  A new module must be added to that list.
- API route files: `routes/api.php` is the **staff** API (mounted under `/api/v1/admin`),
  `routes/customer-api.php` is the **shopper** API (mounted under `/api/v1`). Never add the
  `api/v1` prefix inside the file. Protect groups with `auth:sanctum` plus
  `audience:staff` or `audience:shopper`. Staff web routes use `auth:web`, never bare `auth`.
- Staff are `App\Models\User` with Spatie roles (`StaffRole` enum). Shoppers are
  `App\Modules\Account\Models\ShopperAccount` and never get roles; protect their data with
  ownership checks.
- Permissions are named `resource.action` (for example `customers.view`) and seeded in
  `database/seeders/RolePermissionSeeder.php`. Check them in policies, not only in views.
  Grants are additive (D7): a phase adds a constant pair to the seeder and one migration
  that calls `RolePermissionSeeder::grant()` with only that pair.
- Cache only arrays and scalars, never objects: `cache.serializable_classes` is `false` (A14).
- Business rules throw a module exception extending `Shared\Exceptions\BusinessRuleViolation`
  (error toast on the web, 422 envelope for JSON). Change stock only through
  `StockService` (A15).
- Public identifiers are UUIDs (`HasUuid` trait). Money columns are `decimal`.
- API responses use the `ApiResponses` trait envelope: `success`, `message`, `data`,
  `meta`, `errors`.
- Every migration must run on **MySQL and SQLite**: tests use SQLite in memory and every
  phone runs `migrate --force` on its own SQLite database.

## 6. Commands

```bash
composer install
npm install
php artisan migrate
php artisan test            # main suite, SQLite in memory
composer test-mysql         # locking/concurrency suite, needs an empty MySQL database "dummy_testing"
npm run build
php artisan staff:grant-super-admin you@example.com   # first super-admin on a new server
php artisan db:seed --class=DemoCatalogSeeder         # demo products for development (never production)
php artisan catalog:demo-photos                       # their Pixabay photos (needs PIXABAY_API_KEY)
```

Mobile builds and device steps are in `README.md` and `docs/ecommerce/KNOWN_ISSUES.md`.
The NativePHP build requires the host PHP minor version to match `nativephp.lock`.

## 7. Where things are

| Need | File |
| --- | --- |
| Documentation index | `docs/ecommerce/README.md` |
| Product and stack overview | `docs/ecommerce/PROJECT_OVERVIEW.md` |
| Next task | `docs/ecommerce/NEXT_STEPS.md` |
| Setup and mobile build guide | `README.md` |
| Product release notes | `CHANGELOG.md` (root) |
| Development history | `docs/ecommerce/CHANGELOG.md` |
| Original NativePHP v4 upgrade plan | `outputs/project-improvement-plan.md` |
