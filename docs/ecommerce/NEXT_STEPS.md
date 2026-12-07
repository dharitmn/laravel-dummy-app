# Next steps

Last updated: 2026-12-07, end of Phase 0. Rewrite this file at the end of every session.

## Current position

- Branch: `master`, pushed to `origin`. It contains the NativePHP v4 upgrade and this documentation.
- `origin/upgrade/nativephp-mobile-v4` is stale at `4f4a101`; the work is fully in `master`. Delete that remote branch only with owner approval.
- Remote `origin` is `https://github.com/dharitmn/laravel-dummy-app.git` (updated 2026-12-07). A clone made from the old `dharititcc` URL still works through GitHub redirects, but should be updated with `git remote set-url origin https://github.com/dharitmn/laravel-dummy-app.git`.
- Phase 1 cannot start until the project owner answers decisions D1, D2 and D4.

## Next task 1 — get owner input (blocking)

Ask the project owner to confirm, change or reject each pending decision in
`DECISIONS.md`:

1. D1 — keep the CRM `customers` and `projects` untouched now and retire them after launch?
2. D2 — separate shopper model and guard, or a customer role on `users`?
3. D3 — store currency, launch market, first payment gateway? (needed by Phase 4)
4. D4 — retire the staff mobile app in favour of the customer app?
5. D5 — buy the NativePHP premium plugins? (needed by Phase 7)
6. D6 — one warehouse, tax model, shipping model?

Record each answer in `DECISIONS.md` by moving it to **Approved** with the date and wording.

## Next task 2 — branch for Phase 1

Create `feature/ecommerce-phase-1` from `master` before the first Phase 1 change. Merge back into `master` and push when the phase is reviewed.

## Next task 3 — Phase 1 foundation (after D1, D2, D4 are approved)

Start with the smallest independent item, which does not depend on D1/D2:

1. **Token abilities and expiry for staff tokens.**
   - In `app/Modules/Auth/Services/AuthService.php`, create staff tokens with an ability
     (for example `staff`) and an expiry.
   - Register Sanctum's `abilities`/`ability` middleware aliases in `bootstrap/app.php`
     and apply the staff ability to the existing staff API route groups.
   - Update tests that use `Sanctum::actingAs()` so they pass the staff ability.
   - Schedule `sanctum:prune-expired` in `routes/console.php`.
   - Run `php artisan test`; update `API_DOCUMENTATION.md` and `KNOWN_ISSUES.md` (K1).
2. Then follow the Phase 1 list in `IMPLEMENTATION_STATUS.md`.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs together.
