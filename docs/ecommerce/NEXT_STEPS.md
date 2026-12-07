# Next steps

Last updated: 2026-12-07, after Phase 1 was merged. Rewrite this file at the end of every
session.

## Current position

- `master` at the Phase 1 merge (pull request #1, merge commit `d187a49`), pushed to
  `origin` (`https://github.com/dharitmn/laravel-dummy-app.git`).
- Main suite: 72 tests passing. MySQL suite (`composer test-mysql`): 3 tests passing.
- The local dev database `dummy` has all Phase 1 migrations applied.
- The branch `feature/ecommerce-phase-1` is merged and can be deleted when the owner wants.
- Phase 2 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — first super-admin on each server (owner)

Nobody holds the super-admin role yet. On each environment, grant it to the owner's
existing staff account:

```bash
php artisan staff:grant-super-admin owner@example.com
```

## Next task 2 — Phase 2 (catalog), after the owner's go-ahead

1. `git checkout -b feature/ecommerce-phase-2 master`
2. Ask the owner to decide K19 first: should later phases only **add** permissions to the
   seeded roles (keeping permissions edited in the admin UI), or keep **syncing** them to
   the seeder's list? Phase 2 grants catalog permissions to product-manager.
3. Build in this order, committing each step with tests:
   1. `hsn_codes` migration, model, admin CRUD (code, description, GST rate) — products need it.
   2. `categories` (parent/child) and `brands`.
   3. `attributes` and `attribute_values`.
   4. `products`, `product_variants` (SKU, price, MRP), `variant_attribute_values`,
      `product_images`; publish workflow.
   5. Catalog permissions granted to product-manager.
   6. Regrouped admin sidebar (CRM links stay until the D1 web retirement in Phase 5).
4. Follow `DATABASE_SCHEMA.md` Part 2. Every migration must run on MySQL and SQLite.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and open a pull request for review.