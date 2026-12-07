<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: orders (decision A7). Items and addresses are snapshots, including GST values,
 * so later catalogue, address or tax changes never alter a placed order. Order, payment
 * and fulfilment statuses are separate columns with a status history.
 *
 * (shopper_account_id, idempotency_key) is unique: repeating a checkout request with the
 * same Idempotency-Key returns the first order instead of creating another.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('number', 40)->unique();
            $table->foreignId('shopper_account_id')->constrained('shopper_accounts')->restrictOnDelete();
            $table->string('status', 30)->index();
            $table->string('payment_status', 30);
            $table->string('fulfilment_status', 30);
            $table->string('payment_method', 20);
            $table->char('currency', 3);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_total', 12, 2)->default(0);
            $table->decimal('shipping_total', 12, 2)->default(0);
            $table->decimal('taxable_total', 12, 2);
            $table->decimal('cgst_total', 12, 2)->default(0);
            $table->decimal('sgst_total', 12, 2)->default(0);
            $table->decimal('igst_total', 12, 2)->default(0);
            $table->decimal('tax_total', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->decimal('refunded_total', 12, 2)->default(0);
            $table->string('supply_type', 5);
            $table->char('place_of_supply_state_code', 2);
            $table->char('seller_state_code', 2);
            $table->boolean('prices_include_gst');
            $table->foreignId('shipping_method_id')->nullable()->constrained('shipping_methods')->nullOnDelete();
            $table->string('shipping_method_code', 50);
            $table->string('shipping_method_name', 100);
            $table->decimal('shipping_gst_rate', 5, 2)->default(0);
            $table->decimal('shipping_tax', 12, 2)->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->string('coupon_code', 40)->nullable();
            $table->string('idempotency_key', 100);
            $table->char('request_hash', 64);
            $table->timestamp('reservation_expires_at')->nullable()->index();
            $table->timestamp('placed_at');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->unique(['shopper_account_id', 'idempotency_key']);
            $table->index(['shopper_account_id', 'placed_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('product_name');
            $table->string('variant_label')->nullable();
            $table->string('sku', 64);
            $table->string('hsn_code', 8);
            $table->decimal('gst_rate', 5, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('taxable_value', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->timestamps();
        });

        Schema::create('order_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('type', 10); // shipping, billing
            $table->string('recipient_name', 120);
            $table->string('phone', 20);
            $table->string('line1');
            $table->string('line2')->nullable();
            $table->string('landmark')->nullable();
            $table->string('city', 100);
            $table->char('state_code', 2);
            $table->string('state_name', 100);
            $table->string('postal_code', 10);
            $table->char('country', 2)->default('IN');
            $table->string('gstin', 15)->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'type']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('actor', 20); // shopper, staff, system, gateway
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_addresses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
