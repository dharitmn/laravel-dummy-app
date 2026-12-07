# Project overview

## Goal

Transform the existing Laravel portal into a production-ready e-commerce platform with
three interfaces on one backend:

| Interface | Audience | Technology |
| --- | --- | --- |
| Admin web portal | Staff: catalog, inventory, orders, payments, marketing, system | Livewire 4 + Blade, existing admin layout |
| Storefront website | Shoppers: browse, cart, checkout, account | Livewire 4 + Blade, new storefront layout |
| Customer mobile app | Shoppers, same core features as the storefront | NativePHP Mobile v4 |

This is a long-term commercial project. Work proceeds in reviewed phases (see
`IMPLEMENTATION_STATUS.md`). Existing functionality is kept working until a documented
decision retires it.

## What exists today (verified 2026-12-07)

An internal portal for staff:

- Web portal: dashboard, CRM customers (leads), projects, staff users, roles and
  permissions, notifications, settings, profile.
- Staff mobile app (NativePHP): login, dashboard, customers, projects, notifications,
  profile with camera avatar, device settings. Screens are Blade pages in a WebView that
  call the central API over HTTP.
- REST API at `/api/v1` with Sanctum bearer tokens.

No e-commerce code exists yet.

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

- Remote: `origin` on GitHub, configured as `dharititcc/laravel-dummy-app`. GitHub reports
  the repository moved to `dharitmn/laravel-dummy-app`; the old URL redirects.
- Main branch: `master` (contains all work up to the end of Phase 0). Phase work happens
  on `feature/ecommerce-phase-<n>` branches merged into `master` after review.
