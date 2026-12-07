# Next steps

Last updated: 2026-12-07, at the end of Phase 3. Rewrite this file at the end of every
session.

## Current position

- `feature/ecommerce-phase-2` (catalog) is pushed to `origin` and not merged. The owner opens
  its pull request on GitHub (the GitHub CLI `gh` is not installed on the development
  machine): https://github.com/dharitmn/laravel-dummy-app/compare/master...feature/ecommerce-phase-2
- `feature/ecommerce-phase-3` (inventory) is built **on top of** the Phase 2 branch, because
  inventory needs `product_variants`. Commits: `28c8bc7` (inventory) plus the docs commit.
  Pushed to `origin`. Open its pull request only after Phase 2 is merged, so it shows only
  the Phase 3 changes:
  https://github.com/dharitmn/laravel-dummy-app/compare/master...feature/ecommerce-phase-3
- Main suite: 176 tests passing. MySQL suite (`composer test-mysql`): 9 tests passing.
- The local dev database `dummy` has all Phase 3 migrations applied. Catalog and stock
  tables are empty (smoke-test data was removed).
- Phase 4 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — owner review of Phases 2 and 3

1. The owner merges the Phase 2 pull request, then opens and merges the Phase 3 pull request
   (`feature/ecommerce-phase-3` → `master`). If Phase 2 changed during review, first
   `git checkout feature/ecommerce-phase-3 && git merge master` and run both suites.
2. `git checkout master && git pull`
3. Record both merges (pull request numbers and merge commits) in `IMPLEMENTATION_STATUS.md`,
   `docs/ecommerce/README.md` and `CHANGELOG.md`.
4. On each server: `php artisan migrate`, `npm run build` (new Tailwind classes) and
   `php artisan storage:link` if it was never run. Run a queue worker
   (`php artisan queue:work`) so low-stock alerts are delivered (K26).
5. An admin adds the store's HSN codes under Catalog → HSN codes before products are
   created, and checks the low-stock threshold under Settings → Inventory.

Still open from Phase 1: nobody holds super-admin until the owner runs
`php artisan staff:grant-super-admin <email>` on each server.

Questions for the owner (not blocking): should deleting a variant that still has stock be
refused (K25)? Is view-only stock access for product managers right (A15)?

## Next task 2 — Phase 4 (commerce engine and customer API), after the owner's go-ahead

Phase 4 is large; build and commit it in this order, each step with tests. Read
`API_DOCUMENTATION.md` (customer endpoints), `DATABASE_SCHEMA.md` Part 2 and decisions A6,
A7, D3 and D6 first.

1. `git checkout -b feature/ecommerce-phase-4 master` (after Phases 2 and 3 are merged).
2. Shopper profile and addresses (state code from `config('india.gst_states')`, optional
   GSTIN); shopper password reset endpoints with their own notification (K18).
3. Public catalog API on `Product::visible()`: home, categories, products, product detail,
   search. Show only active variants and products with an active HSN code (K22).
4. Cart (guest token and shopper, merge on login) and wishlist. Carts never reserve stock.
5. `TaxService` (CGST + SGST intra-state, IGST inter-state, rates from `hsn_codes`, prices
   inclusive or exclusive per `tax.prices_include_gst`), flat-rate `shipping_methods`,
   coupon engine. Never hardcode a rate or charge.
6. Checkout quote and order placement with an idempotency key. Add to `StockService` a
   method that locks several inventory rows in ascending ID order and writes `sale` or
   `reservation` movements with the order as `reference` (A7, A15).
7. Payment gateway contract with `fake`, `cod` and `razorpay` drivers. Razorpay test keys
   come from the owner and live only in `.env`; tests use the fake driver. Signature
   verification, webhooks with an event ledger (unique event IDs), refunds; a scheduled job
   releases expired reservations.
8. Order lifecycle, cancellation (stock back through `StockService`), returns, shipments.
9. Remove the legacy unprefixed staff API mount (Phase 1 note in `API_DOCUMENTATION.md`).
10. Permissions for orders and payments as a new constant pair plus one grant migration (D7).
11. Tests: cart, coupons, GST intra and inter state, checkout totals, order creation,
    payment verification, duplicate webhooks, cancellation, refunds, data isolation, API
    auth; concurrent checkout of the last unit in the MySQL suite.

Every migration must run on MySQL and SQLite.

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and open a pull request for review (or give the owner
the GitHub compare link if `gh` is not installed).
