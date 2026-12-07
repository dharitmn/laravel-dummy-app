<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3: append-only stock ledger. Every change to inventories.on_hand or
 * inventories.reserved writes one row here, in the same transaction. Rows are never
 * updated or deleted (the StockMovement model refuses both).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained('product_variants')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            // adjustment, sale, return, reservation, release, cancellation (StockMovementType).
            $table->string('type', 20);
            // Signed change: to on_hand for adjustment, sale, return and cancellation; to
            // reserved for reservation and release.
            $table->integer('quantity');
            $table->integer('on_hand_after');
            $table->integer('reserved_after');
            // Why stock was adjusted (AdjustmentReason); null for order-driven movements.
            $table->string('reason', 30)->nullable();
            $table->string('note', 500)->nullable();
            // The order, return or other record that caused the movement (Phase 4).
            $table->nullableMorphs('reference');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['variant_id', 'warehouse_id', 'id']);
            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
