<?php

/*
|--------------------------------------------------------------------------
| Shop (customer-facing) settings that are not admin-editable
|--------------------------------------------------------------------------
|
| Store values that admins change (tax, cash on delivery, thresholds) live in the
| settings table. Prices, tax rates and shipping charges never live here.
|
*/

return [

    // Page that completes a shopper password reset (storefront, Phase 6, or an app deep
    // link). Receives ?token=...&email=... . Never the staff reset page (K18).
    'password_reset_url' => env('SHOP_PASSWORD_RESET_URL', rtrim((string) env('APP_URL', 'http://localhost'), '/').'/shop/reset-password'),

    // The store's business time zone. Dates stay stored in UTC; this zone decides the
    // Indian financial year of an invoice (April to March) and how admin screens and
    // invoices show dates (decision D8).
    'timezone' => env('SHOP_TIMEZONE', 'Asia/Kolkata'),

    // Most units of one variant in a cart line.
    'max_quantity_per_line' => (int) env('SHOP_MAX_QUANTITY_PER_LINE', 10),

    // Guest carts are deleted this many days after their last change.
    'guest_cart_days' => (int) env('SHOP_GUEST_CART_DAYS', 30),

    // Order numbers: PREFIX-YYMMDD-XXXXXX (also the Razorpay receipt, max 40 ASCII chars).
    'order_number_prefix' => env('SHOP_ORDER_NUMBER_PREFIX', 'ORD'),

    // Minutes stock stays reserved for an order awaiting online payment (decision A7).
    'payment_window_minutes' => (int) env('SHOP_PAYMENT_WINDOW_MINUTES', 30),

    // Online payment gateway driver: razorpay or fake (tests and local development).
    'payment_gateway' => env('SHOP_PAYMENT_GATEWAY', 'razorpay'),

    // PaymentGateway class for each driver name (decision A6). The fake driver refuses to
    // run when APP_ENV=production.
    'payment_gateways' => [
        'razorpay' => App\Modules\Payment\Gateways\RazorpayGateway::class,
        'fake' => App\Modules\Payment\Gateways\FakeGateway::class,
    ],

    // ShippingProvider class for each shipping_methods.driver value (decision D6).
    'shipping_drivers' => [
        'flat' => App\Modules\Shipping\Providers\FlatRateProvider::class,
    ],

];
