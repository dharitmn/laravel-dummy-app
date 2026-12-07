<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: payments (decisions A6, A7, D3).
 * - payments: one row per gateway payment attempt; (gateway, gateway_order_id) and
 *   (gateway, gateway_payment_id) are unique, so a payment is never recorded twice.
 * - payment_webhook_events: ledger of verified webhook deliveries; (gateway, event_id) is
 *   unique, so a redelivered event is processed once.
 * - refunds: idempotency_key is sent to the gateway, so a retried refund is not repeated.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->string('gateway', 20);
            $table->string('gateway_order_id', 64)->nullable();
            $table->string('gateway_payment_id', 64)->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->index();
            $table->string('method', 30)->nullable();
            $table->string('error_code', 100)->nullable();
            $table->string('error_description')->nullable();
            $table->json('raw')->nullable();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_order_id']);
            $table->unique(['gateway', 'gateway_payment_id']);
        });

        Schema::create('payment_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id', 100);
            $table->string('type', 60);
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('error')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('order_id')->constrained('orders')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('reason')->nullable();
            $table->string('status', 20)->index();
            $table->string('idempotency_key', 64)->unique();
            $table->string('gateway_refund_id', 64)->nullable()->unique();
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('error')->nullable();
            $table->json('raw')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payments');
    }
};
