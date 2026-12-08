# Project overview

## Goal

Transform the existing Laravel portal into a production-ready e-commerce platform with
three interfaces on one backend:

| Interface | Audience | Technology |
| --- | --- | --- |
| Admin web portal | Staff: catalog, inventory, orders, payments, marketing, reviews, system | Livewire 4 + Blade, existing admin layout, under `/admin` (D10) |
| Storefront website | Shoppers: browse, cart, checkout, account, reviews | Blade (Livewire 4 available), storefront layout, at the site root (D10); built in Phase 6 |
| Customer mobile app | Shoppers, same core features as the storefront | NativePHP Mobile v4 |

This is a long-term commercial project. Work proceeds in reviewed phases (see
`IMPLEMENTATION_STATUS.md`). Existing functionality is kept working until a documented
decision retires it.

## Approved product direction (summary of `DECISIONS.md`, 2026-12-07)

| Topic | Direction |
| --- | --- |
| Market | India. Currency INR (₹) |
| Shoppers | Separate `shopper_accounts` table and `customer` guard; `users` stays for staff |
| Payments | Razorpay first, cash on delivery, Stripe later through the same gateway contract |
| Tax | GST: CGST + SGST intra-state, IGST inter-state; rates and HSN codes configurable |
| Shipping | Configurable flat-rate methods first; courier integrations later |
| Stock | One default warehouse; schema supports many |
| CRM | Retired from the active app; tables and data preserved |
| Mobile | Staff app replaced by a customer shopping app (staff app kept in Git) |
| Website addresses | Storefront at `/`, admin under `/admin` (D10) |
| Reviews | Only buyers with a delivered order; published after staff approval (D11) |
| Premium NativePHP plugins | Deferred. Secure token storage is required before production release |

## What existed before the transformation (verified 2026-12-07)

An internal portal for staff:

- Web portal: dashboard, CRM customers (leads), projects, staff users, roles and
  permissions, notifications, settings, profile.
- Staff mobile app (NativePHP): login, dashboard, customers, projects, notifications,
  profile with camera avatar, device settings. Screens are Blade pages in a WebView that
  call the central API over HTTP.
- REST API at `/api/v1` with Sanctum bearer tokens.

No e-commerce code existed then. Since then Phases 1–6 built the e-commerce backend,
admin and storefront, and Phase 7 removed the CRM code and the staff mobile app (D12; the
CRM tables are kept, Git tag `staff-mobile-app-final`). See `IMPLEMENTATION_STATUS.md`.

## Technology stack (installed versions)

| Layer | Package or tool | Version |
| --- | --- | --- |
| Language | PHP (composer constraint `^8.4`) | 8.5.x on the dev host |
| Framework | laravel/framework | 13.39 |
| API auth | laravel/sanctum | 4.x |
| UI | livewire/livewire | 4.4.8 |
| Authorization | spatie/laravel-permission | 8.3.2 |
| Audit | spatie/laravel-activitylog | 4.12 |
| Billing (installed, unused) | laravel/cashier | 16.9 (brings stripe/stripe-php 21.x) |
| Mobile | nativephp/mobile | 4.6.1 |
| Mobile plugin | nativephp/mobile-camera | 1.1.0 |
| Dev tooling | laravel/telescope (dev), laravel/pint, phpunit 12.5 | |
| Frontend build | Vite 8, Tailwind CSS 4, laravel-vite-plugin 3.2 | no JavaScript framework |
| Database | MySQL (dev and production); SQLite in tests and on devices | |
| Queue, cache, sessions | `database` driver | |

## Environments

- **Local development:** Laragon on Windows, site `http://dummy.test`, MySQL.
- **Phone testing:** the portal is exposed through a tunnel (ngrok or Cloudflare) and the
  tunnel URL goes in `APP_URL` and `MOBILE_API_BASE_URL`. See `README.md`.
- **Production:** not set up yet (Phase 8).

## Repository

- Remote: `origin` = `https://github.com/dharitmn/laravel-dummy-app.git` (the repository
  moved from `dharititcc/laravel-dummy-app`; the old URL still redirects).
- Main branch: `master` (contains all work up to the end of Phase 0). Phase work happens
  on `feature/ecommerce-phase-<n>` branches merged into `master` after review.
