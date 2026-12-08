# Known issues and limitations

Each entry: what it is, why it matters, and the planned fix or workaround. Remove an entry
only when the fix is merged, and note the removal in `CHANGELOG.md`. Numbers are never
reused.

Resolved and removed so far: **K3** (default admin user created on phones, fixed in
Phase 1.8), **K13** (no MySQL test connection, fixed in Phase 1.9), **K19** (role seeder
reset seeded roles; decided by D7 and fixed in Phase 2), **K18** (shopper password reset
not wired; built in Phase 4.1 with its own notification and `shop.password_reset_url`),
**K30** (no coupon or banner admin screens; built in Phase 5.3 and 5.4), **K33** (no order
admin screen; built in Phase 5.1), **K34** (rule refusals logged as errors; fixed in Phase
5.8), **K44** (`/` in the NativePHP shell opened the staff app; the redirect was removed with
the staff app in Phase 7, D12).

## Security

**K1. Tokens issued before Phase 1 never expire.**
Since Phase 1, new staff and shopper tokens carry an audience ability and an expiry.
Tokens created earlier have the wildcard ability and no expiry. They still only work for
their own account type, but they stay valid until revoked.
Fix: after every staff phone runs a build from Phase 1 or later, delete the old tokens
(`personal_access_tokens` rows with `expires_at` null), before Phase 8 at the latest.

**K2. The mobile bundle contains the whole codebase.**
Server secrets are now stripped from the bundled `.env` (Phase 1.8: passwords, tokens,
payment keys, mail username). Admin-only PHP code and views are still inside the app
bundle, though they cannot reach server data without a staff token. Phase 7 removed the
staff app and the CRM code, but the admin modules are still bundled.
Since Phase 7.3 the build machine's `storage/app/private` (CRM backups, preview
credentials) and `storage/app/public` (uploads) are excluded. The admin modules stay: the
phone boots every module listed in `ModuleServiceProvider` and runs every module's
migrations on its own SQLite database, so removing their folders would break the boot.
Fix: a device-only module list (only `MobileApp`, `Shared` and what the boot needs), then
exclude the admin modules and views; verify with a device build.

**K4. Trusted proxies are set to `*`.**
`bootstrap/app.php` trusts every proxy for local tunnel testing. In production this lets
clients spoof their IP. Fix: restrict to the real proxy addresses before Phase 8.

**K17. A fresh server install creates `admin@example.com` with a default password.**
The baseline seed migration still creates this account on a new server database (it is
skipped on phones since Phase 1.8). Fix before Phase 8: create the first account with
`php artisan staff:grant-super-admin` after a manual user creation, or require the
password to be changed on first login.

## Mobile (NativePHP 4.6.1)

**K5. Rebuilt apps keep running the old PHP code.**
The shell re-extracts the PHP bundle only when `NATIVEPHP_APP_VERSION` or
`NATIVEPHP_APP_VERSION_CODE` changes. After installing a new build with the same version,
run `adb shell pm clear <app id>` or bump the version code.

**K6. A Gradle-only build reuses a stale PHP bundle.**
`gradlew assembleDebug` repackages whatever bundle is already staged. After changing PHP
or Blade code, always build with `php artisan native:run android`.

**K7. Debug builds include `require-dev` packages.**
Any dev package that hooks into requests must not register inside the shell. Telescope
crashed the app this way (`gethostname()` is missing on Android PHP); it is now guarded in
`AppServiceProvider::register()`.

**K8. `<webview>` cannot load a URL.**
The EDGE `<webview>` element only accepts inline HTML, so native and web screens cannot
be mixed inside one screen. The app boots in WebView mode (`NATIVEPHP_BOOT_MODE=web`);
the parked `/home` native route was removed in Phase 7. Core 4.6.1 also has no on-device
renderer for most EDGE elements without the `nativephp/native-ui` plugin (D13).

**K9. Premium plugins are not installed.**
Biometrics, push notifications, geolocation and secure storage facades exist in core but
do nothing without paid plugins. Their calls return null or false without an error (the
staff app's device settings screen that used them was removed in Phase 7). The purchase is
deferred (D5; evaluation in D5). The customer app keeps its token in the encrypted
`TokenStore` file instead, the owner-approved alternative (D13). Connectivity is detected
from failed requests, not from the `Network` facade.

**K10. `APP_URL` is replaced on the phone.**
The shell overrides `APP_URL` to `http://127.0.0.1`. The phone reaches the server through
`MOBILE_API_BASE_URL`, which must equal the public tunnel or server URL.

**K11. Host PHP must match `nativephp.lock`.**
`native:run` refuses to build if the host PHP minor version differs from the locked
version (currently 8.5).

## Development environment

**K12. Telescope is blocked through a tunnel.**
Telescope's `laravel/sentinel` dependency returns 401 for requests that arrive through a
trusted proxy with a public client IP. Open Telescope at the local host instead.

**K14. A stray line in the local `.env`.**
On the original developer machine, line 89 of `.env` was a bare value without a key and
broke every artisan command; it was commented out and needs the owner to fix or remove
it. `.env` is not in Git.

**K15. Composer 2.4 on the original machine.**
It prints PHP 8.5 deprecation notices, and it does not support the `@no_additional_args`
marker used by the stock `composer test` script, so `composer test` fails there. Use
`php artisan test` directly, or run `composer self-update` (2.5 or newer).

**K16. An editor scratch file is committed.**
`storage/framework/lsp-64350ef6e8582d54.php` was committed in `4f4a101`. It is generated by
an editor language server and should be removed from Git and ignored.

**K20. `php artisan test --configuration=...` exits with code 1.**
With a custom PHPUnit configuration, the artisan test wrapper returns exit code 1 even
when every test passes. `composer test-mysql` therefore calls `vendor/bin/phpunit`
directly.

**K27. Running artisan with `--database=sqlite` on a developer machine creates a file.**
The `sqlite` connection takes its database name from `DB_DATABASE`, so
`php artisan migrate:fresh --env=testing --database=sqlite` created and wiped a SQLite file
called `dummy` in the project root (Phase 4; the MySQL database was not touched and the file
was deleted). Never run `migrate:fresh` by hand. Tests get their in-memory SQLite database
from `phpunit.xml`; just run `php artisan test`.

## Catalog (Phase 2)

**K21. SKUs and slugs of deleted rows cannot be reused.**
Products and variants are soft deleted so orders can keep referring to them, and their
`slug` and `sku` columns stay unique across deleted rows. Creating a new variant with the
SKU of a deleted one is refused. Workaround: use a new SKU. A restore screen for deleted
products and variants is not built yet.

**K22. Deactivating things does not unpublish products.**
Deactivating a variant, an HSN code or a brand, or hiding a category, leaves the product's
status as it was. `Product::visible()` already hides products in hidden categories, and a
published product always keeps one active variant. Since Phase 4 the storefront API, the
cart and checkout also refuse inactive variants and products whose HSN code is inactive,
so nothing unsellable can be bought; the admin product list still shows such products as
published.

**K23. Product images are served at full size.**
Uploads (up to 4 MB) are stored and served as uploaded, with no resizing or thumbnails,
from the `public` disk, which needs `php artisan storage:link` on each server. Fix before
the storefront and app (Phases 6–7): generate resized copies, or move images to object
storage with a resizing service.

## Inventory (Phase 3)

**K24. No warehouse management screen.**
The migration creates one default warehouse, "Main warehouse" (code `MAIN`, no state code),
and every stock screen works on it (D6). Its name and state code can only be changed in
the database for now. Fix: add a warehouse screen and a warehouse picker on the stock
screens when the store opens a second warehouse.

**K25. Deleting a variant or product leaves its stock behind, hidden.**
Stock rows and movements of a deleted variant are kept (the ledger is permanent) but no
longer listed on the stock screens; the movement history still shows them as deleted.
Units still on the shelf are no longer counted anywhere. Workaround: record a stock count of
zero before deleting a variant that still has stock. Fix: warn or refuse in
`ProductVariantService::delete()` when stock is on hand (decide with the owner).

**K26. Low-stock alerts need a queue worker.**
`LowStockNotification` is queued like the existing project notification. With
`QUEUE_CONNECTION=database` the alerts wait in the `jobs` table until
`php artisan queue:work` runs. Production setup is Phase 8.

## Commerce engine (Phase 4)

**K28. Payments and order mail need a queue worker and the scheduler.**
Webhook processing (`ProcessPaymentWebhook`), order notifications and low-stock alerts are
queued, and unpaid orders expire through `orders:expire-unpaid` in the scheduler. A server
needs `php artisan queue:work` running and a cron entry for `php artisan schedule:run`
every minute. Without the worker, webhooks are stored but not applied (the shopper's
`/payments/verify` call still confirms the order). Production setup is Phase 8.

**K29. Returns and shipments are whole-order only; cash refunds are manual.**
An order ships in one shipment and is returned as a whole (A16). Returning some lines,
exchanges and split shipments are not supported. Cash collected on delivery is refunded
outside the system: the order is marked returned and the payment stays recorded as
captured. Fix with the returns workflow (Phase 5 or later, owner to decide).

**K31. Razorpay is tested only against a faked API.**
`RazorpayGateway` follows Razorpay's documented API (orders, payments, refunds, signatures,
webhooks) and is tested with `Http::fake()`. It has not yet run against Razorpay's test
mode. Before launch: set the test keys in `.env`, register the webhook URL
`https://<host>/api/v1/payments/webhook/razorpay` with the events `payment.captured`,
`payment.failed`, `order.paid`, `refund.processed` and `refund.failed`, set payments to be
captured automatically in the Razorpay dashboard (an authorized but uncaptured payment
never confirms an order), and run a test payment, a failed payment and a refund. The
webhook URL must be public HTTPS.

**K32. A failed automatic refund needs a staff retry.**
When the gateway refuses or cannot be reached during a cancellation or return, the refund
is stored as `failed` and a note is added to the order history. Since Phase 5 the order page
shows a red notice and the failed refund with its error, and the dashboard counts orders
with a failed refund; staff retry with the refund form (or
`POST /api/v1/admin/orders/{id}/refunds`). Nobody is notified by email yet. Automatic
refunds of orphan payments (A17) retry on their own when the webhook is redelivered.

## Admin sales operations (Phase 5)

**K35. GST figures do not net off returns (by decision D9).**
An invoice is issued when an order ships (D8) and is final. If the order is later returned
or refunded, the invoice stays, and the GST section of the sales report still counts it.
Refunds appear in the report's refund column on the day they were processed. Any GST
adjustment for returns is handled outside the system; the order list filtered by
"Returned" and the refunds on each order give the accountant what they need. This is the
approved behaviour, not a planned fix.

**K36. Reports add up orders in PHP.**
The sales report reads the period's orders and refunds and groups them by day in PHP, so
days follow `shop.timezone` on both MySQL and SQLite. That is quick for thousands of orders
a month. With much larger volumes, add daily summary tables (Phase 8 query work).

**K37. The `app.timezone` setting does nothing.**
The old CRM settings page has an `app.timezone` value (UTC) that no code reads. The store's
time zone for invoices, reports and admin dates is `SHOP_TIMEZONE` in `.env`
(`config/shop.php`, default `Asia/Kolkata`). Remove or wire the setting in a later clean-up.

**K38. Shoppers cannot be blocked from the admin.**
The Customers screens (`/admin/customers`) are read-only. Deactivating a shopper (`is_active`) still needs the
database. Add an action with its own permission if support needs it.

**K39. Invoices for orders shipped before Phase 5.**
Orders that shipped before the Phase 5 migrations have no invoice. Run
`php artisan invoices:issue-missing` once after deploying; it numbers them in shipping order
and dates them the day it runs.

**K40. Local signed links work over https only.**
In the `local` environment `AppServiceProvider` forces `https` URLs (for tunnels such as
ngrok or Cloudflare). The invoice `download_url` is therefore signed for
`https://dummy.test/...`; opening the same path over `http` fails the signature check with
403. Open the link exactly as the API returns it. Production is not affected when
`APP_URL` and the served scheme match.

## Storefront website (Phase 6)

**K41. No sitemap and no robots rules for the shop.**
Product and category pages have canonical links, meta descriptions and schema.org data,
and filtered listings are `noindex`, but there is no `sitemap.xml`, and `public/robots.txt`
allows everything (including `/admin`, `/cart`, `/checkout` and `/account`, which need a
sign-in or are not useful to index). Add a generated sitemap and robots rules before launch
(Phase 8 SEO work).

**K42. Reviews cannot be edited or withdrawn by the shopper.**
A shopper writes one review per product and cannot change or delete it; support handles
requests in the admin (reject hides it). Shoppers are not told when their review is
approved or rejected (they see the status on the product page and through
`GET /products/{slug}/reviews/mine`). No photos on reviews.

**K43. Storefront pages are full-page forms.**
The storefront is server-rendered Blade: changing the address, delivery method or coupon at
checkout reloads the page with a new server quote, and cart changes post a form. Alpine
(shipped with Livewire) is used only for the variant picker. This keeps one code path with
the API services and works without JavaScript except for Razorpay Checkout. Livewire
components can be added later on the same services if smoother updates are wanted.

## Customer mobile app (Phase 7)

**K45. The customer app has not been checked on a phone yet.**
The screens (Phase 7.3, D13) pass the feature tests and a browser check in a
`native:jump`-style server, but no `native:run android` build has been made with them.
Things only a device shows: the WebView reaching `MOBILE_API_BASE_URL`, the Keystore-held
`APP_KEY` across app restarts, deep links, Razorpay Checkout inside the WebView, the back
button. Fix: an Android build and walk-through by the owner (`native:run` is run from the
owner's terminal).

**K46. Local `.env` files may still point the shell at the staff app.**
A development `.env` created before Phase 7 has `NATIVEPHP_START_URL=/mobile/dashboard`,
which now answers 404 on the phone. Set it to `/app` (as in `.env.example`) before the next
`native:run`. (`RouteIntoApp` would also send it to `/app`, but only from a known shop path.)

**K47. Old CRM rows in the activity log.**
The dashboard's recent activity can still list old CRM changes, shown as "(customer)" or
"(project)", with no link. The rows are kept on purpose (D12). They age out of the list as
new activity is logged.

**K48. The customer app is read-only offline.**
Saved screens (home, catalog, product, cart, wishlist, orders, addresses, profile) are shown
from the last successful read for up to 7 days, marked as offline; prices and stock may
have changed. Adding to the cart, checkout, payments and every form need a connection and
answer "You are offline...". There is no queue of offline changes. A screen never opened
before shows the offline page.

**K49. Some app screens open server pages.**
Razorpay Checkout loads Razorpay's script in the WebView (needs a connection to Razorpay).
The invoice screen shows the GST invoice from the API; its download link is the server's
signed invoice URL and opens in the WebView. Images load from the server's URLs. Android
App Links (`https` deep links) also need the server to publish `/.well-known/assetlinks.json`,
which is not built yet; the `dummyapp://` scheme works without it.

**K50. Shopper tokens on the phone last 60 days.**
The lifetime is `auth.api_tokens.shopper_expiration_days`. The app keeps the token until it
is refused (401), then asks the shopper to sign in again.
There is no refresh token. Signing out from the app revokes the token on the server; when
the phone is offline at sign-out, the token is only forgotten on the phone and stays valid
on the server until it expires.

