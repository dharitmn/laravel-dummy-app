# Next steps

Last updated: 2026-12-07, end of Phase 1. Rewrite this file at the end of every session.

## Current position

- Phase 1 is complete on branch `feature/ecommerce-phase-1`, pushed to `origin`
  (`https://github.com/dharitmn/laravel-dummy-app.git`). `master` does not contain it yet.
- Main suite: 72 tests passing. MySQL suite: 3 tests passing.
- The local dev database `dummy` has the Phase 1 migrations applied; CRM data untouched
  (26 customers, 38 projects at the time).
- The owner reviews Phase 1 before it is merged and before Phase 2 starts.

## Next task 1 — owner review of Phase 1 (blocking)

Show the owner the Phase 1 summary in `CHANGELOG.md` and the new decisions A9–A12 in
`DECISIONS.md`. After approval:

```bash
git checkout master
git merge --ff-only feature/ecommerce-phase-1
git push origin master
```

Then grant the first super-admin on each server environment:

```bash
php artisan staff:grant-super-admin owner@example.com
```

## Next task 2 — start Phase 2 (catalog) on a new branch

1. `git checkout -b feature/ecommerce-phase-2 master`
2. Decide K19 first (whether the role seeder adds or syncs permissions in later phases),
   because Phase 2 grants catalog permissions to product-manager.
3. Build in this order, committing each step with tests:
   1. `hsn_codes` migration, model, admin CRUD (code, description, GST rate) — needed by products.
   2. `categories` (parent/child) and `brands`.
   3. `attributes` and `attribute_values`.
   4. `products`, `product_variants` (SKU, price, MRP), `variant_attribute_values`,
      `product_images`; publish workflow.
   5. Catalog permissions (`catalog.*` or per resource) granted to product-manager.
   6. Regrouped admin sidebar.
4. Follow the schema in `DATABASE_SCHEMA.md` Part 2 and keep every migration SQLite-safe.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin`.
