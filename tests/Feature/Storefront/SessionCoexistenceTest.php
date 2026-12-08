<?php

namespace Tests\Feature\Storefront;

use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Decision D10: the staff and shopper guards share one browser session without
 * interfering. Signing in to the admin keeps a shopper signed in to the shop.
 */
class SessionCoexistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_sign_in_keeps_the_shopper_session(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $staff = User::factory()->create();

        $this->post('/login', ['email' => $shopper->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($shopper, 'customer');

        $this->post('/admin/login', ['email' => $staff->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($staff, 'web');

        $this->get('/account')->assertOk();
    }
}
