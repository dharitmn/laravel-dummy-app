<?php

namespace Tests\Feature\Account;

use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Phase 4 task 4.1: shopper profile and password change.
 */
class ShopperProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_shopper_can_read_and_update_their_profile(): void
    {
        $shopper = ShopperAccount::factory()->create(['name' => 'Old Name']);
        $client = $this->actingAsShopperToken($shopper);

        $client->getJson('/api/v1/profile')->assertOk()->assertJsonPath('data.account.name', 'Old Name');

        $client->putJson('/api/v1/profile', ['name' => 'New Name', 'phone' => '9876543210', 'email' => 'hijack@example.com'])
            ->assertOk()
            ->assertJsonPath('data.account.name', 'New Name');

        $shopper->refresh();
        $this->assertSame('New Name', $shopper->name);
        // Email is not editable through the profile endpoint.
        $this->assertNotSame('hijack@example.com', $shopper->email);
    }

    public function test_changing_the_password_needs_the_current_one_and_signs_out_other_devices(): void
    {
        $shopper = ShopperAccount::factory()->create(['password' => 'old-pass-123']);
        $shopper->createToken('tablet', ['shopper']);
        $current = $shopper->createToken('phone', ['shopper']);

        $this->withToken($current->plainTextToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'wrong-pass',
                'password' => 'new-pass-456',
                'password_confirmation' => 'new-pass-456',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->withToken($current->plainTextToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'old-pass-123',
                'password' => 'new-pass-456',
                'password_confirmation' => 'new-pass-456',
            ])
            ->assertOk();

        $shopper->refresh();
        $this->assertTrue(Hash::check('new-pass-456', $shopper->password));
        $this->assertSame([$current->accessToken->id], $shopper->tokens()->pluck('id')->all());
    }
}
