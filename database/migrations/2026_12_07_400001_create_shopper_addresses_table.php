<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: shopper address book (decisions D2 and D6). state_code is the GST state code
 * that decides CGST + SGST or IGST at checkout. Orders copy the address, so editing or
 * deleting an address never changes a past order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopper_addresses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('shopper_account_id')->constrained('shopper_accounts')->cascadeOnDelete();
            $table->string('label', 40)->nullable();
            $table->string('recipient_name', 120);
            $table->string('phone', 20);
            $table->string('line1');
            $table->string('line2')->nullable();
            $table->string('landmark')->nullable();
            $table->string('city', 100);
            $table->string('state_code', 2);
            $table->string('postal_code', 10);
            $table->char('country', 2)->default('IN');
            $table->string('gstin', 15)->nullable();
            $table->boolean('is_default_shipping')->default(false);
            $table->boolean('is_default_billing')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shopper_account_id', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopper_addresses');
    }
};
