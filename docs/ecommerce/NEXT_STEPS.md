# Next steps

Last updated: 2026-12-07, at the end of Phase 2. Rewrite this file at the end of every
session.

## Current position

- Branch `feature/ecommerce-phase-2` (from `master` at `e5f6f5b`), pushed to `origin`. The
  owner opens the pull request on GitHub (the GitHub CLI `gh` is not installed on the
  development machine). Commits: `7ab20f3` (settings cache fix), `821cc18` (catalog),
  `0809830` (dashboard CRM visibility), plus the docs commits.
- Main suite: 132 tests passing. MySQL suite (`composer test-mysql`): 6 tests passing.
- The local dev database `dummy` has all Phase 2 migrations applied. The catalog tables are
  empty (smoke-test data was removed).
- Phase 3 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — owner review of Phase 2

The owner reviews and merges the pull request. After the merge:

1. `git checkout master && git pull`
2. Record the merge (pull request number and merge commit) in `IMPLEMENTATION_STATUS.md`,
   `docs/ecommerce/README.md` and `CHANGELOG.md`.
3. On each server: `php artisan migrate`, `npm run build` (new Tailwind classes in the catalog
   screens) and `php artisan storage:link` if it was never run (product images and brand
   logos are served from the `public` disk).
4. An admin adds the store's HSN codes with their GST rates under Catalog → HSN codes before
   anyone creates products. Product managers cannot add HSN codes (A13).

Still open from Phase 1: nobody holds super-admin until the owner runs
`php artisan staff:grant-super-admin <email>` on each server.

## Next task 2 — Phase 3 (inventory), after the owner's go-ahead

1. `git checkout -b feature/ecommerce-phase-3 master`
2. Build in this order, committing each step with tests:
   1. `warehouses` migration with one default warehouse created by the migration (D6),
      `inventories` (variant × warehouse, `on_hand`, `reserved`, `low_stock_threshold`,
      unique pair) and `stock_movements` (append-only ledger). See `DATABASE_SCHEMA.md` Part 2.
   2. `StockService` in a new Inventory module: adjust stock inside a transaction with
      `lockForUpdate()`, write a movement row for every change, never let `on_hand` go
      negative. Add `Inventory` to `ModuleServiceProvider::$modules`.
   3. Admin screens: stock levels per variant (filter by product, low stock), adjustment
      form with a required reason, movement history. Show stock on the product workspace.
   4. Low-stock alert: notification to inventory managers when stock crosses the threshold.
   5. Permissions `inventory.view`, `inventory.adjust` (names to confirm when building):
      add a `INVENTORY_PERMISSIONS` / `INVENTORY_ROLE_PERMISSIONS` pair to
      `RolePermissionSeeder`, include it in `run()`, and add one migration that calls
      `grant()` with only that pair (D7). Grant to inventory-manager.
   6. Sidebar: add an Inventory `x-nav-group`.
   7. Tests: adjustments and ledger; concurrent adjustment protection in the MySQL suite
      (`tests/MySql`), since SQLite cannot test row locks.
3. Every migration must run on MySQL and SQLite.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and open a pull request for review (or give the owner
the GitHub compare link if `gh` is not installed).
