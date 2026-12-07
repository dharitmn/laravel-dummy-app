<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Notifications\ShopperResetPasswordNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Phase 4 task 4.1: shopper password reset on its own broker (fixes K18).
 */
class ShopperPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_shopper_gets_the_shopper_reset_email(): void
    {
        Notification::fake();
        config(['shop.password_reset_url' => 'https://shop.example.test/reset']);
        $shopper = ShopperAccount::factory()->create(['email' => 'asha@example.com']);

        $this->postJson('/api/v1/forgot-password', ['email' => 'Asha@Example.com'])->assertOk();

        Notification::assertSentTo($shopper, ShopperResetPasswordNotification::class, function ($notification) use ($shopper) {
            $url = $notification->toMail($shopper)->actionUrl;

            return str_starts_with($url, 'https://shop.example.test/reset?') && str_contains($url, 'email=asha%40example.com');
        });
        Notification::assertNotSentTo($shopper, ResetPassword::class);
        $this->assertSame(1, DB::table('shopper_password_reset_tokens')->count());
        $this->assertSame(0, DB::table('password_reset_tokens')->count());
    }

    public function test_the_answer_does_not_reveal_whether_an_account_exists(): void
    {
        Notification::fake();
        ShopperAccount::factory()->create(['email' => 'asha@example.com']);
        User::factory()->create(['email' => 'staff@example.com']);

        $known = $this->postJson('/api/v1/forgot-password', ['email' => 'asha@example.com'])->assertOk()->json('message');
        $unknown = $this->postJson('/api/v1/forgot-password', ['email' => 'nobody@example.com'])->assertOk()->json('message');
        $staff = $this->postJson('/api/v1/forgot-password', ['email' => 'staff@example.com'])->assertOk()->json('message');

        $this->assertSame($known, $unknown);
        $this->assertSame($known, $staff);
        // A staff email never gets a reset through the shopper endpoint.
        Notification::assertSentTimes(ShopperResetPasswordNotification::class, 1);
        Notification::assertSentTimes(ResetPassword::class, 0);
    }

    public function test_an_inactive_shopper_gets_no_reset_email(): void
    {
        Notification::fake();
        ShopperAccount::factory()->create(['email' => 'asha@example.com', 'is_active' => false]);

        $this->postJson('/api/v1/forgot-password', ['email' => 'asha@example.com'])->assertOk();

        Notification::assertNothingSent();
    }

    public function test_a_valid_token_resets_the_password_and_revokes_tokens(): void
    {
        Notification::fake();
        $shopper = ShopperAccount::factory()->create(['email' => 'asha@example.com']);
        $shopper->createToken('phone', ['shopper']);

        $this->postJson('/api/v1/forgot-password', ['email' => 'asha@example.com']);
        $token = null;
        Notification::assertSentTo($shopper, ShopperResetPasswordNotification::class, function ($n) use (&$token) {
            $token = $n->token;

            return true;
        });

        $this->postJson('/api/v1/reset-password', [
            'token' => 'not-the-token',
            'email' => 'asha@example.com',
            'password' => 'brand-new-789',
            'password_confirmation' => 'brand-new-789',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/v1/reset-password', [
            'token' => $token,
            'email' => 'Asha@Example.com',
            'password' => 'brand-new-789',
            'password_confirmation' => 'brand-new-789',
        ])->assertOk();

        $shopper->refresh();
        $this->assertTrue(Hash::check('brand-new-789', $shopper->password));
        $this->assertSame(0, $shopper->tokens()->count());
        $this->assertSame(0, DB::table('shopper_password_reset_tokens')->count());
    }

    public function test_reset_requests_are_rate_limited(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/forgot-password', ['email' => 'asha@example.com'])->assertOk();
        }

        $this->postJson('/api/v1/forgot-password', ['email' => 'asha@example.com'])->assertTooManyRequests();
    }
}
