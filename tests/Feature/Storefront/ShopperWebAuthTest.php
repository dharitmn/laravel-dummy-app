<?php

namespace Tests\Feature\Storefront;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Notifications\ShopperResetPasswordNotification;
use App\Modules\Cart\Models\Cart;
use App\Modules\Cart\Services\CartService;
use App\Modules\Cart\Support\StorefrontCart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Shopper sign-up, sign-in, sign-out and password reset on the storefront (guard
 * "customer", decision D10).
 */
class ShopperWebAuthTest extends TestCase
{
    use PlacesOrders;
    use RefreshDatabase;
    use SeedsRolesAndPermissions;

    public function test_a_visitor_creates_an_account_and_is_signed_in_as_a_shopper(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');

        $this->post('/register', [
            'name' => 'Asha Patel',
            'email' => 'Asha@Example.com',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/account');

        $shopper = ShopperAccount::query()->where('email', 'asha@example.com')->sole();
        $this->assertAuthenticatedAs($shopper, 'customer');
        $this->assertGuest('web');
        $this->get('/account')->assertOk()->assertSee('Asha Patel');
    }

    public function test_sign_up_rejects_a_taken_email(): void
    {
        ShopperAccount::factory()->create(['email' => 'asha@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Asha', 'email' => 'asha@example.com', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');
    }

    public function test_a_shopper_signs_in_and_out(): void
    {
        $shopper = ShopperAccount::factory()->create(['email' => 'asha@example.com']);

        $this->get('/login')->assertOk();
        $this->post('/login', ['email' => 'asha@example.com', 'password' => 'password'])->assertRedirect('/account');
        $this->assertAuthenticatedAs($shopper, 'customer');
        $this->assertNotNull($shopper->fresh()->last_login_at);

        // Signed in: the sign-in page sends the shopper to the account.
        $this->get('/login')->assertRedirect('/account');

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest('customer');
    }

    public function test_wrong_passwords_and_inactive_accounts_are_refused(): void
    {
        ShopperAccount::factory()->create(['email' => 'asha@example.com']);
        ShopperAccount::factory()->inactive()->create(['email' => 'off@example.com']);

        $this->from('/login')->post('/login', ['email' => 'asha@example.com', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->from('/login')->post('/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('customer');
    }

    public function test_staff_credentials_do_not_open_the_storefront_account(): void
    {
        User::factory()->create(['email' => 'staff@example.com', 'password' => Hash::make('password')]);

        $this->from('/login')->post('/login', ['email' => 'staff@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('customer');
    }

    public function test_a_staff_session_is_not_a_shopper_session(): void
    {
        $this->actingAs($this->admin(), 'web')->get('/account')->assertRedirect('/login');
    }

    public function test_signing_out_of_the_shop_keeps_a_staff_session_in_the_same_browser(): void
    {
        $admin = $this->admin();
        $shopper = ShopperAccount::factory()->create();

        $this->actingAs($admin, 'web')->actingAs($shopper, 'customer')->post('/logout')->assertRedirect('/');

        $this->assertGuest('customer');
        $this->assertAuthenticatedAs($admin, 'web');
    }

    public function test_guests_are_sent_to_the_shop_sign_in(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_a_guest_cart_joins_the_account_on_sign_in(): void
    {
        $this->setUpStore();
        $carts = app(CartService::class);
        [$guestCart, $token] = $carts->findOrCreate(null, null);
        $carts->add($guestCart, $this->variant, 2);

        $this->withSession([StorefrontCart::SESSION_KEY => $token])
            ->post('/login', ['email' => $this->shopper->email, 'password' => 'password'])
            ->assertRedirect('/account')
            ->assertSessionMissing(StorefrontCart::SESSION_KEY);

        $cart = Cart::query()->where('shopper_account_id', $this->shopper->id)->sole();
        $this->assertSame(2, (int) $cart->items()->sum('quantity'));
    }

    public function test_the_password_reset_pages_work_end_to_end(): void
    {
        Notification::fake();
        $shopper = ShopperAccount::factory()->create(['email' => 'asha@example.com']);

        $this->get('/forgot-password')->assertOk();
        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'asha@example.com'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status');

        $url = null;
        Notification::assertSentTo($shopper, ShopperResetPasswordNotification::class, function ($notification) use ($shopper, &$url) {
            $url = $notification->toMail($shopper)->actionUrl;

            return true;
        });
        $this->assertStringStartsWith(url('/reset-password').'?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->get('/reset-password?'.http_build_query($query))->assertOk()->assertSee('Choose a new password');
        $this->post('/reset-password', [
            'token' => $query['token'],
            'email' => 'asha@example.com',
            'password' => 'brand-new-pass',
            'password_confirmation' => 'brand-new-pass',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('brand-new-pass', $shopper->fresh()->password));
    }
}
