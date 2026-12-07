<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 1 task 1.5: staff and shoppers can never reach each other's APIs or
 * sessions (decision D2).
 */
class AudienceSeparationTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_a_shopper_token_cannot_reach_the_staff_api(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $plain = $shopper->createToken('pixel-9', ['shopper'])->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/admin/auth/me')->assertForbidden();
        $this->withToken($plain)->getJson('/api/v1/admin/customers')->assertForbidden();
        // The legacy staff paths are protected the same way.
        $this->withToken($plain)->getJson('/api/v1/customers')->assertForbidden();
        $this->withToken($plain)->getJson('/api/v1/users')->assertForbidden();
    }

    public function test_a_shopper_token_with_a_wildcard_ability_still_cannot_reach_the_staff_api(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $plain = $shopper->createToken('misissued')->plainTextToken; // ability "*"

        $this->withToken($plain)->getJson('/api/v1/admin/auth/me')->assertForbidden();
    }

    public function test_a_staff_token_cannot_reach_the_shopper_api(): void
    {
        $admin = $this->admin();
        $plain = $admin->createToken('staff-phone', ['staff'])->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_a_staff_user_token_carrying_the_shopper_ability_is_still_rejected(): void
    {
        $user = User::factory()->create();
        $plain = $user->createToken('misissued', ['shopper'])->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_shopper_credentials_do_not_work_on_the_staff_login(): void
    {
        $shopper = ShopperAccount::factory()->create(['password' => 'secret-pass-123']);

        $this->postJson('/api/v1/admin/auth/login', [
            'email' => $shopper->email,
            'password' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ])->assertUnprocessable();
    }

    public function test_staff_credentials_do_not_work_on_the_shopper_login(): void
    {
        $user = User::factory()->create(['password' => 'secret-pass-123']);

        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ])->assertUnprocessable();
    }

    public function test_the_same_email_can_exist_separately_as_staff_and_as_shopper(): void
    {
        $user = User::factory()->create(['email' => 'same@example.com', 'password' => 'staff-pass-123']);
        ShopperAccount::factory()->create(['email' => 'same@example.com', 'password' => 'shopper-pass-123']);

        $this->postJson('/api/v1/admin/auth/login', [
            'email' => 'same@example.com', 'password' => 'staff-pass-123', 'device_name' => 'a',
        ])->assertOk()->assertJsonPath('data.user.uuid', $user->uuid);

        $this->postJson('/api/v1/login', [
            'email' => 'same@example.com', 'password' => 'staff-pass-123', 'device_name' => 'b',
        ])->assertUnprocessable();
    }

    public function test_a_shopper_web_session_grants_no_access_to_the_staff_portal(): void
    {
        $shopper = ShopperAccount::factory()->create();

        $this->actingAs($shopper, 'customer')
            ->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_a_staff_web_session_is_not_a_shopper_session(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin, 'web')->get('/dashboard')->assertOk();

        $this->assertTrue(Auth::guard('web')->check());
        $this->assertFalse(Auth::guard('customer')->check());
    }
}
