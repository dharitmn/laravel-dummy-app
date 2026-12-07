<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 3 (decision D6): stock is kept per warehouse from day one. The store starts with
 * one default warehouse, created here. Exactly one warehouse is the default; the
 * Warehouse model and StockService rely on it (enforced in code, because a partial
 * unique index is not portable between MySQL and SQLite).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('warehouses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            // GST state code of the warehouse (two digits), for multi-state stores later.
            $table->string('state_code', 2)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        if (DB::table('warehouses')->doesntExist()) {
            DB::table('warehouses')->insert([
                'name' => 'Main warehouse',
                'code' => 'MAIN',
                'state_code' => null,
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
