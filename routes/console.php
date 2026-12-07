<?php

use App\Models\User;
use App\Modules\RolePermission\Enums\StaffRole;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Bootstraps the first super-admin. Only a super-admin can grant the role in the
// admin UI, so the first one has to be granted from the server console.
Artisan::command('staff:grant-super-admin {email}', function (string $email) {
    $user = User::query()->where('email', mb_strtolower(trim($email)))->first();

    if ($user === null) {
        $this->error("No staff user found with email {$email}.");

        return 1;
    }

    $user->assignRole(StaffRole::SuperAdmin->value);

    activity('roles')
        ->performedOn($user)
        ->withProperties(['role' => StaffRole::SuperAdmin->value, 'source' => 'console'])
        ->log('role_granted');

    $this->info("{$user->email} is now a super-admin.");

    return 0;
})->purpose('Grant the super-admin role to an existing staff user');

// Remove API tokens that expired more than a day ago (config/auth.php api_tokens).
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Delete guest carts that expired (shop.guest_cart_days after their last change).
Schedule::command('model:prune', ['--model' => [\App\Modules\Cart\Models\Cart::class]])->daily();

// Release stock held by online orders whose payment window passed (decision A7). Each
// order is checked with the gateway first, so a late webhook cannot lose a payment.
Artisan::command('orders:expire-unpaid', function (\App\Modules\Payment\Services\PaymentService $payments) {
    $this->info($payments->expireOverdue().' unpaid orders expired.');
})->purpose('Expire online orders whose payment window has passed');

Schedule::command('orders:expire-unpaid')->everyFiveMinutes()->withoutOverlapping();

// One-off after the Phase 5 upgrade: orders shipped before invoices existed get one now
// (decision D8). Safe to run again; orders with an invoice are skipped.
Artisan::command('invoices:issue-missing', function (\App\Modules\Order\Services\InvoiceService $invoices) {
    $this->info($invoices->issueMissing().' invoices issued.');
})->purpose('Issue GST invoices for shipped orders that have none');
