# Development changelog

One entry per development session, newest first. Record what changed, the commits, the
test result, and anything left unfinished. Product release notes live in the root
`CHANGELOG.md`.

## 2026-12-07 — Phase 0: owner decisions recorded

- Recorded owner decisions D1–D6 as Approved in `DECISIONS.md`, each with an
  implementation approach: CRM retired by flags with data preserved, `shopper_accounts`
  with a `customer` guard, India/INR with Razorpay and cash on delivery, customer app
  replacing the staff app, premium plugins deferred with secure storage as a release gate,
  one warehouse with GST (CGST/SGST/IGST) and flat-rate shipping.
- Updated `PROJECT_OVERVIEW.md`, `ARCHITECTURE.md`, `DATABASE_SCHEMA.md`,
  `API_DOCUMENTATION.md`, `IMPLEMENTATION_STATUS.md`, `NEXT_STEPS.md`, `KNOWN_ISSUES.md`
  and `CLAUDE.md` to match.
- No application code, migrations or data were changed. Phase 1 waits for owner review.

## 2026-12-07 — Phase 0: housekeeping and continuity system

- Reviewed uncommitted work on `upgrade/nativephp-mobile-v4`.
- Committed the owner's trusted-proxies change separately (`aa28270`).
- Committed the NativePHP v4 upgrade, Telescope and dependency updates (`9bb7f63`).
- Added `CLAUDE.md` and the `docs/ecommerce/` documentation set: index, overview,
  architecture, database schema, API documentation, implementation status, decisions,
  known issues, next steps and this changelog.
- Recorded approved architecture decisions A1–A8 and pending decisions D1–D6.
- No application code, migrations or data were changed.
- Tests: 26 passed before the commits (no code changed afterwards).
- Merged `upgrade/nativephp-mobile-v4` into `master` (fast-forward) and pushed to `origin`.
- Updated `origin` to the new GitHub location `dharitmn/laravel-dummy-app`.
- Still waiting for the owner: decisions D1–D6.

## 2026-10-29 — Dependency update

- Updated Composer and npm packages within their constraints: laravel/framework 13.39,
  livewire 4.4.8, nativephp/mobile 4.6.1 (ships the robocopy timeout fix),
  nativephp/mobile-camera 1.1.0, vite 8.3.5. `composer audit` clean.

## 2026-10-19 — Device fixes after the NativePHP v4 upgrade

- WebView boot mode, start URL `/mobile/dashboard`; `/home` native route parked.
- `MOBILE_API_BASE_URL` restored because the shell overrides `APP_URL` on device.
- Laravel Telescope added for local development and guarded out of the mobile shell.
- Mobile login error shows the underlying exception when debugging.

## 2026-09-30 — NativePHP 3.3.7 to 4.5 upgrade (phases A–E)

- Required PHP `^8.4`, nativephp/mobile `^4.5` and nativephp/mobile-camera.
- Published `NativeServiceProvider`, registered the camera plugin, rebuilt the Android
  shell, added the root `routes/mobile.php`. Plan in `outputs/project-improvement-plan.md`.
