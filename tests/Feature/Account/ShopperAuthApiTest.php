<?php

namespace Tests\Feature\Account;

use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 1 tasks 1.3 and 1.4: shopper registration and token authentication.
 */
class ShopperAuthApiTest extends TestCase
{
    use RefreshDatabase;

    private function registrationPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Patel',
            'email' => 'Asha@Example.com',
            'phone' => '9876543210',
            'password' => 'secret-pass-123',
            'password_confirmation' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ], $overrides);
    }

    public function test_a_shopper_can_register_and_receives_a_shopper_token(): void
    {
        config(['auth.api_tokens.shopper_expiration_days' => 60]);
        $staffUsersBefore = \App\Models\User::query()->count();

        $response = $this->postJson('/api/v1/register', $this->registrationPayload());

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.account.email', 'asha@example.com')
            ->assertJsonStructure(['data' => ['account' => ['uuid', 'name', 'email', 'phone'], 'token']]);

        $account = ShopperAccount::query()->sole();
        $token = $account->tokens()->sole();

        $this->assertSame(['shopper'], $token->abilities);
        $this->assertTrue($token->expires_at->between(now()->addDays(59), now()->addDays(61)));
        // Registration creates a shopper account, never a staff user.
        $this->assertSame($staffUsersBefore, \App\Models\User::query()->count());
    }

    public function test_registration_rejects_a_duplicate_email_in_any_letter_case(): void
    {
        ShopperAccount::factory()->create(['email' => 'asha@example.com']);

        $this->postJson('/api/v1/register', $this->registrationPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_registration_requires_a_confirmed_password(): void
    {
        $this->postJson('/api/v1/register', $this->registrationPayload(['password_confirmation' => 'different']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_a_shopper_can_log_in_and_fetch_their_account(): void
    {
        $account = ShopperAccount::factory()->create(['password' => 'secret-pass-123']);

        $token = $this->postJson('/api/v1/login', [
            'email' => strtoupper($account->email),
            'password' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ])->assertOk()->json('data.token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.account.uuid', $account->uuid);

        $this->assertNotNull($account->fresh()->last_login_at);
    }

    public function test_login_fails_with_a_wrong_password(): void
    {
        $account = ShopperAccount::factory()->create();

        $this->postJson('/api/v1/login', [
            'email' => $account->email,
            'password' => 'wrong-password',
            'device_name' => 'pixel-9',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_an_inactive_shopper_cannot_log_in(): void
    {
        $account = ShopperAccount::factory()->inactive()->create(['password' => 'secret-pass-123']);

        $this->postJson('/api/v1/login', [
            'email' => $account->email,
            'password' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ])->assertUnprocessable();
    }

    public function test_logging_in_again_from_the_same_device_replaces_the_token(): void
    {
        $account = ShopperAccount::factory()->create(['password' => 'secret-pass-123']);
        $credentials = ['email' => $account->email, 'password' => 'secret-pass-123', 'device_name' => 'pixel-9'];

        $this->postJson('/api/v1/login', $credentials)->assertOk();
        $this->postJson('/api/v1/login', $credentials)->assertOk();

        $this->assertSame(1, $account->tokens()->count());
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $account = ShopperAccount::factory()->create(['password' => 'secret-pass-123']);
        $token = $this->postJson('/api/v1/login', [
            'email' => $account->email,
            'password' => 'secret-pass-123',
            'device_name' => 'pixel-9',
        ])->json('data.token');

        $this->withToken($token)->postJson('/api/v1/logout')->assertOk();

        $this->assertSame(0, $account->tokens()->count());
    }

    public function test_guests_cannot_reach_protected_shopper_endpoints(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/logout')->assertUnauthorized();
    }
}
