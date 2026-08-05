<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Customer\Models\Customer;
use App\Modules\Project\Models\Project;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Note: model events must stay enabled so HasUuid can assign UUIDs.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            SettingsSeeder::class,
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
        $admin->syncRoles(['admin']);

        $manager = User::query()->firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Manager User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
        $manager->syncRoles(['manager']);

        // Demo data for local development only.
        if (app()->environment('local') && Customer::query()->count() === 0) {
            Customer::factory(25)
                ->create(['created_by' => $admin->id])
                ->each(function (Customer $customer) use ($manager) {
                    Project::factory(rand(0, 3))->create([
                        'customer_id' => $customer->id,
                        'assigned_to' => $manager->id,
                        'created_by' => $manager->id,
                    ]);
                });
        }
    }
}
