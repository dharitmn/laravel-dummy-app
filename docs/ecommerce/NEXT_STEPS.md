# Next steps

Last updated: 2026-12-07, end of Phase 0. Rewrite this file at the end of every session.

## Current position

- Branch `master` at the latest commit, pushed to `origin`
  (`https://github.com/dharitmn/laravel-dummy-app.git`). Working tree clean.
- Phase 0 is complete. All six owner decisions (D1–D6) are **Approved** in `DECISIONS.md`.
- Phase 1 has not started. The owner asked to review the updated documentation and
  checklist before Phase 1 begins.
- `origin/upgrade/nativephp-mobile-v4` is stale at `4f4a101`; everything is in `master`.
  Delete that remote branch only with owner approval.
- A clone made from the old `dharititcc` URL still works through GitHub redirects; update
  it with `git remote set-url origin https://github.com/dharitmn/laravel-dummy-app.git`.

## Next task — start Phase 1 after the owner's go-ahead

1. Create the branch: `git checkout -b feature/ecommerce-phase-1 master`.
2. Do **task 1.1, staff token abilities and expiry**, first. It touches only existing code:
   - `app/Modules/Auth/Services/AuthService.php`: create staff tokens with the `staff`
     ability and an expiry (for example 30 days, from config, not hardcoded).
   - `bootstrap/app.php`: register Sanctum middleware aliases `abilities`
     (`Laravel\Sanctum\Http\Middleware\CheckAbilities`) and `ability`
     (`Laravel\Sanctum\Http\Middleware\CheckForAnyAbility`).
   - Staff API route groups in each module's `routes/api.php`: add `abilities:staff`.
     Existing tokens with ability `*` still pass.
   - Tests that call `Sanctum::actingAs($user)` must pass `['staff']`.
   - `routes/console.php`: schedule `sanctum:prune-expired`.
   - Run `php artisan test`. Update `API_DOCUMENTATION.md`, `KNOWN_ISSUES.md` (K1) and
     `IMPLEMENTATION_STATUS.md`.
3. Continue with tasks 1.2 to 1.10 in `IMPLEMENTATION_STATUS.md`, committing after each
   task with its tests.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin`.
