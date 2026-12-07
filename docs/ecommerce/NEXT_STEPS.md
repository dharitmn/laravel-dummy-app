# Next steps

Last updated: 2026-12-07, after the Phase 2 and 3 merges. Rewrite this file at the end of every
session.

## Current position

- Phases 0–3 are merged into `master`: Phase 2 (catalog) through pull request #2
  (`bbcd69c`), Phase 3 (inventory) through pull request #3 (`86fb479`). `master` matches the
  reviewed branches.
- Main suite: 176 tests passing. MySQL suite (`composer test-mysql`): 9 tests passing.
- The local dev database `dummy` has every migration applied. Catalog and stock tables are
  empty.
- Phase 4 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — server steps after the Phase 2 and 3 merges (owner)

1. On each server: `git pull`, `php artisan migrate`, `npm run build` (new Tailwind
   classes) and `php artisan storage:link` if it was never run.
2. Run a queue worker (`php artisan queue:work`) so low-stock alerts are delivered (K26).
3. An admin adds the store's HSN codes under Catalog → HSN codes before products are
   created, and checks the low-stock threshold under Settings → Inventory.
4. Still open from Phase 1: nobody holds super-admin until the owner runs
   `php artisan staff:grant-super-admin <email>` on each server.

Questions for the owner (not blocking): should deleting a variant that still has stock be
refused (K25)? Is view-only stock access for product managers right (A15)?

## Next task 2 — Phase 4 (commerce engine and customer API), after the owner's go-ahead

Phase 4 is large; build and commit it in this order, each step with tests. Read
`API_DOCUMENTATION.md` (customer endpoints), `DATABASE_SCHEMA.md` Part 2 and decisions A6,
A7, D3 and D6 first.

1. `git checkout -b feature/ecommerce-phase-4 master`.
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
