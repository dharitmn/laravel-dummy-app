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
