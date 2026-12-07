<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shopper (e-commerce customer) accounts, separate from staff `users` (decision D2).
 * Must stay compatible with MySQL and SQLite (decision A4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopper_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 20)->nullable()->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        // Separate from the staff password_reset_tokens table so a staff member and
        // a shopper sharing an email address can never consume each other's resets.
        Schema::create('shopper_password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopper_password_reset_tokens');
        Schema::dropIfExists('shopper_accounts');
    }
};
