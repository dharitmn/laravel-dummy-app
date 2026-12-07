<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 5: GST tax invoices (decision D8). One invoice per order, issued when the order
 * ships. Numbers are PREFIX-YYYY-NNNNNN, unique and consecutive within an Indian
 * financial year (April to March); invoice_sequences holds the last number per year and
 * is locked while a number is taken. Additive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_sequences', function (Blueprint $table) {
            $table->id();
            // "2627" for 1 April 2026 to 31 March 2027.
            $table->char('financial_year', 4)->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('order_id')->unique()->constrained('orders')->restrictOnDelete();
            // GST allows at most 16 characters.
            $table->string('number', 16)->unique();
            $table->char('financial_year', 4);
            $table->unsignedInteger('sequence');
            $table->timestamp('issued_at');
            // Seller and buyer as they were when the invoice was issued.
            $table->json('seller');
            $table->json('buyer');
            $table->string('supply_type', 10);
            $table->char('place_of_supply_state_code', 2);
            $table->char('currency', 3);
            $table->decimal('taxable_total', 12, 2);
            $table->decimal('cgst_total', 12, 2);
            $table->decimal('sgst_total', 12, 2);
            $table->decimal('igst_total', 12, 2);
            $table->decimal('tax_total', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->timestamps();

            $table->unique(['financial_year', 'sequence']);
            $table->index('issued_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('invoice_sequences');
    }
};
