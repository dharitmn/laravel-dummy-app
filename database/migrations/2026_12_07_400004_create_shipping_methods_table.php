<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4: shipping methods (decision D6). Charges are rows edited in the admin, never
 * code. "driver" picks the ShippingProvider ("flat" now, courier drivers later). Soft
 * deleted so orders can still name the method they used.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('description')->nullable();
            $table->string('delivery_estimate', 60)->nullable();
            $table->string('driver', 30)->default('flat');
            $table->decimal('rate', 12, 2)->default(0);
            $table->decimal('free_over_amount', 12, 2)->nullable();
            $table->boolean('is_cod_available')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_methods');
    }
};
