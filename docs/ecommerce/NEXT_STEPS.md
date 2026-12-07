# Next steps

Last updated: 2026-12-07, at the end of Phase 4. Rewrite this file at the end of every
session.

## Current position

- Phases 0–3 are merged into `master` (pull requests #1–#3).
- Phase 4 (commerce engine and customer API) code, commits `add95fe` (4.1) to `2aa34d5`
  (4.7), is merged into `master` through pull request #4 (merge commit `049f057`).
- The owner merged before the last commit was pushed: the review fixes (seven small bugs
  found while documenting the API, with tests) and all Phase 4 documentation are on
  `feature/ecommerce-phase-4-wrapup`, branched from the merged `master`. **Not merged yet.**
- Main suite: 287 tests passing on the wrap-up branch. MySQL suite: 12 passing.
- The local dev database `dummy` has every Phase 4 migration applied. Commerce tables are
  empty (the smoke-test rows were removed).
- Phase 5 has not started. The owner gives the go-ahead for each phase.

## Next task 1 — owner: merge the Phase 4 wrap-up, then set up servers

1. Open a pull request from `feature/ecommerce-phase-4-wrapup` into `master`
   (`https://github.com/dharitmn/laravel-dummy-app/compare/master...feature/ecommerce-phase-4-wrapup`;
   `gh` is not installed on the development machine), review, merge. No migrations in it.
2. After the merge, on each server: `git pull`, `php artisan migrate`, run
   `php artisan queue:work` and a cron entry for `php artisan schedule:run` every minute
   (webhooks, order mail and unpaid-order expiry need both, K28).
3. Store setup before taking orders: set the seller state under Settings (checkout is
   refused until it is set), decide `tax.shipping_gst_rate` (empty means shipping is not
   taxed, A18), check the cash on delivery settings, and create at least one shipping
   method under Sales → Shipping methods.
4. Razorpay (K31): put the **test** keys in `.env` (`RAZORPAY_KEY_ID`,
   `RAZORPAY_KEY_SECRET`, `RAZORPAY_WEBHOOK_SECRET`, `SHOP_PAYMENT_GATEWAY=razorpay`),
   register the webhook URL and events, turn on automatic capture, then run one paid, one
   failed and one refunded test payment. Never commit keys.

Questions for the owner (not blocking Phase 5):
- Returns are whole-order and cash refunds are handled outside the system (K29). Is that
  acceptable for launch, or should Phase 5 build line-level returns?
- GST invoice number format (needed for Phase 5): ask the store's accountant.
- Still open from earlier phases: K25 (deleting a variant that has stock), view-only stock
  for product managers (A15), the first super-admin (`php artisan staff:grant-super-admin`).

## Next task 2 — Phase 5 (admin sales operations and dashboard), after the go-ahead

Read `DECISIONS.md` A16–A19 and `API_DOCUMENTATION.md` (staff order endpoints) first.
Admin screens are Livewire and must call the existing services (`OrderLifecycleService`,
`RefundService`, `CouponService`, `ShippingService`); no business logic in components.

1. `git checkout -b feature/ecommerce-phase-5 master` (after the wrap-up branch is merged).
2. Orders screen: list with the same filters as `GET /api/v1/admin/orders`, order page with
   items, GST breakdown, addresses, payments, refunds, shipment, history; actions for
   status, cancel, return and refund with the existing permissions. Highlight failed
   refunds (K32).
3. Shopper customers screen (read-only list and detail with orders and addresses).
4. Coupons admin (create, edit, deactivate, usage) — new `coupons.*` permissions as a
   constant pair plus one grant migration (D7); marketing role gets them. Banners and
   featured products with the public `/banners` endpoint (K30).
5. GST tax invoices with sequential numbering, after the owner confirms the format (D6).
6. Commerce dashboard: revenue, orders by status, top products, low stock.
7. CRM web retirement (D1): back up CRM tables, `crm.web_enabled` flag, hide CRM
   navigation and widgets, document the rollback.
8. Consider K34 (stop logging rule refusals as errors) while touching exception handling.
9. Tests for every screen's permission checks and the CRM flag on and off.

Every migration must run on MySQL and SQLite. Never run `migrate:fresh` by hand (K27).

## Before ending the next session

Update `IMPLEMENTATION_STATUS.md`, this file and `CHANGELOG.md`; commit code and docs
together; push the branch to `origin` and give the owner the compare link for the pull
request.
