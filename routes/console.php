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

// Development only (D15): swap the demo catalogue's placeholder images for free Pixabay
// photos. Needs PIXABAY_API_KEY; products that already have a photo are skipped.
Artisan::command('catalog:demo-photos {--force : Replace photos added by an earlier run too}', function (\Database\Seeders\Support\DemoCatalogPhotos $photos) {
    try {
        $result = $photos->run((bool) $this->option('force'), fn (string $line) => $this->line($line));
    } catch (\RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    $this->info("{$result['replaced']} photos added, {$result['skipped']} skipped, {$result['failed']} failed.");
    $this->line('Credits: storage/app/private/'.\Database\Seeders\Support\DemoCatalogPhotos::CREDITS_FILE);

    return $result['failed'] > 0 ? 1 : 0;
})->purpose('Replace demo catalogue placeholders with free Pixabay photos (development only)');

// Retired CRM (decisions D1, D12): the CRM tables are kept. These commands use the query
// builder only, so they work without the removed CRM code.
Artisan::command('crm:backup {directory : A folder outside the application}', function (string $directory, \App\Modules\Shared\Services\CrmArchiveService $archive) {
    try {
        $result = $archive->backup($directory);
    } catch (\InvalidArgumentException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    foreach ($result['counts'] as $table => $count) {
        $this->line("{$table}: {$count} rows");
    }
    $this->info("Backup written to {$result['path']}");
    $this->line("SHA-256 {$result['sha256']}");

    return 0;
})->purpose('Back up the CRM tables and CRM log rows to a JSON file');

Artisan::command('crm:restore {file}', function (string $file, \App\Modules\Shared\Services\CrmArchiveService $archive) {
    try {
        $added = $archive->restore($file);
    } catch (\InvalidArgumentException $e) {
        $this->error($e->getMessage());

        return 1;
    }

    foreach ($added as $table => $count) {
        $this->line("{$table}: {$count} rows added");
    }
    $this->info('Restore finished. Rows already in the database were left as they are.');

    return 0;
})->purpose('Put back CRM rows from a crm:backup file (missing rows only)');
