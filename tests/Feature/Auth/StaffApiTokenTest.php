<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Phase 1 task 1.1 and 1.2: staff tokens carry the staff ability and expire,
 * and the staff API is served under /api/v1/admin only (legacy mount removed in Phase 4).
 */
class StaffApiTokenTest extends TestCase
{
    use RefreshDatabase;

    private function loginAndGetToken(User $user, string $prefix = '/api/v1/admin'): string
    {
        return $this->postJson("{$prefix}/auth/login", [
            'email' => $user->email,
            'password' => 'secret-password',
            'device_name' => 'phpunit-device',
        ])->assertOk()->json('data.token');
    }

    public function test_staff_login_issues_a_staff_ability_token_with_configured_expiry(): void
    {
        config(['auth.api_tokens.staff_expiration_days' => 30]);
        $user = User::factory()->create(['password' => 'secret-password']);

        $this->loginAndGetToken($user);

        $token = $user->tokens()->sole();
        $this->assertSame(['staff'], $token->abilities);
        $this->assertNotNull($token->expires_at);
        $this->assertTrue($token->expires_at->between(now()->addDays(29), now()->addDays(31)));
    }

    public function test_staff_api_is_served_under_the_admin_prefix_only(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->loginAndGetToken($user);

        $this->withToken($token)->getJson('/api/v1/admin/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.uuid', $user->uuid);

        // The legacy unprefixed staff paths are gone (Phase 4).
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertNotFound();
        $this->postJson('/api/v1/auth/login', [
            'email' => $user->email, 'password' => 'secret-password', 'device_name' => 'x',
        ])->assertNotFound();
        $this->withToken($token)->getJson('/api/v1/customers')->assertNotFound();
    }

    public function test_tokens_issued_before_abilities_existed_keep_working(): void
    {
        $user = User::factory()->create();
        // Tokens created before Phase 1 have the wildcard ability.
        $plain = $user->createToken('old-device')->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/admin/auth/me')->assertOk();
    }

    public function test_a_staff_user_token_without_the_staff_ability_is_forbidden(): void
    {
        $user = User::factory()->create();
        $plain = $user->createToken('wrong-ability', ['shopper'])->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/admin/auth/me')
            ->assertForbidden()
            ->assertJsonPath('success', false)
            ->assertJsonPath('errors', null);
    }

    public function test_an_expired_staff_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $plain = $user->createToken('expired', ['staff'], now()->subMinute())->plainTextToken;

        $this->withToken($plain)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
    }

    public function test_logout_on_the_admin_prefix_revokes_the_token(): void
    {
        $user = User::factory()->create(['password' => 'secret-password']);
        $token = $this->loginAndGetToken($user);

        $this->withToken($token)->postJson('/api/v1/admin/auth/logout')->assertOk();

        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_expired_tokens_are_pruned_daily(): void
    {
        $commands = collect(app(Schedule::class)->events())->pluck('command')->implode("\n");

        $this->assertStringContainsString('sanctum:prune-expired', $commands);
    }
}
