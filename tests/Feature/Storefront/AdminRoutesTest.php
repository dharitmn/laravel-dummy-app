<?php

namespace Tests\Feature\Storefront;

use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Decision D10: the admin portal lives under /admin, behind the staff guard, and old admin
 * bookmarks redirect there.
 */
class AdminRoutesTest extends TestCase
{
    use RefreshDatabase;
    use SeedsRolesAndPermissions;

    public function test_admin_sends_guests_to_the_staff_login_and_staff_to_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();

        $this->actingAs($this->admin(), 'web')->get('/admin')->assertRedirect('/admin/dashboard');
    }

    public function test_admin_pages_send_guests_to_the_staff_login(): void
    {
        foreach (['/admin/dashboard', '/admin/orders', '/admin/products', '/admin/settings'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }

    public function test_a_signed_in_shopper_gets_no_admin_page(): void
    {
        $shopper = ShopperAccount::factory()->create();

        foreach (['/admin/dashboard', '/admin/orders', '/admin/products', '/admin/users'] as $path) {
            $this->actingAs($shopper, 'customer')->get($path)->assertRedirect('/admin/login');
        }
    }

    public function test_every_admin_web_route_needs_the_staff_guard(): void
    {
        $open = ['login', 'login.store', 'password.request', 'password.email', 'password.reset', 'password.store', 'admin'];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'admin') || in_array($route->getName(), $open, true)) {
                continue;
            }

            $this->assertContains('auth:web', $route->gatherMiddleware(), "/{$route->uri()} is not behind auth:web");
        }
    }

    public function test_old_admin_bookmarks_redirect_permanently(): void
    {
        $this->get('/dashboard')->assertStatus(301)->assertRedirect('/admin/dashboard');
        $this->get('/orders/abc?tab=history')->assertStatus(301)->assertRedirect('/admin/orders/abc?tab=history');
        $this->get('/catalog/products/5/edit')->assertStatus(301)->assertRedirect('/admin/products/5/edit');
        $this->get('/inventory')->assertStatus(301)->assertRedirect('/admin/inventory');
    }

    public function test_route_names_are_unchanged(): void
    {
        $this->assertSame(url('/admin/orders'), route('orders.index'));
        $this->assertSame(url('/admin/products'), route('catalog.products.index'));
        $this->assertSame(url('/admin/login'), route('login'));
    }

    public function test_the_root_is_the_storefront_even_for_signed_in_staff(): void
    {
        $this->get('/')->assertOk()->assertSee('New arrivals');
        $this->actingAs($this->admin(), 'web')->get('/')->assertOk()->assertDontSee('href="'.route('dashboard').'"', false);
    }
}
