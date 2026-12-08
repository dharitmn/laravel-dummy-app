<?php

namespace Tests\Feature\Account;

use App\Livewire\Sales\ShoppersTable;
use App\Models\User;
use App\Modules\Account\Models\ShopperAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.2: read-only shopper screens (shoppers.view).
 */
class ShopperAdminWebTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    private function asStaff(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->actingAs($user, 'web');
    }

    public function test_shoppers_need_shoppers_view(): void
    {
        $shopper = ShopperAccount::factory()->create(['name' => 'Asha Patel']);

        $this->asStaff($this->withRole('marketing'))->get('/admin/customers')->assertForbidden();
        $this->get("/admin/customers/{$shopper->uuid}")->assertForbidden();

        $this->asStaff($this->withRole('support'))->get('/admin/customers')->assertOk()->assertSee('Asha Patel')->assertSee('All customers');
        $this->get('/admin/dashboard')->assertSee(route('shoppers.index'))->assertSee('Customers');
    }

    public function test_the_table_searches_and_filters(): void
    {
        ShopperAccount::factory()->create(['name' => 'Asha Patel', 'email' => 'asha@example.com']);
        ShopperAccount::factory()->create(['name' => 'Ravi Shah', 'email' => 'ravi@example.com', 'is_active' => false]);
        $this->asStaff($this->withRole('support'));

        Livewire::test(ShoppersTable::class)
            ->assertSee('Asha Patel')->assertSee('Ravi Shah')
            ->set('search', 'asha@')
            ->assertSee('Asha Patel')->assertDontSee('Ravi Shah')
            ->set('search', '')
            ->set('status', 'inactive')
            ->assertDontSee('Asha Patel')->assertSee('Ravi Shah');
    }

    public function test_the_shopper_page_shows_profile_addresses_and_orders(): void
    {
        $this->setUpStore();
        $order = $this->placeOrder('cod');

        $this->asStaff($this->withRole('order-manager'))->get("/admin/customers/{$this->shopper->uuid}")
            ->assertOk()
            ->assertSee($this->shopper->email)
            ->assertSee($this->address->line1)
            ->assertSee('Orders (1)')
            ->assertSee(route('orders.show', $order));

        // Shoppers have no edit or delete actions here.
        $this->put("/admin/customers/{$this->shopper->uuid}", ['name' => 'X'])->assertMethodNotAllowed();
    }

    public function test_old_shopper_addresses_redirect_to_customers(): void
    {
        $this->assertSame(url('/admin/customers'), route('shoppers.index'));
        $this->asStaff($this->withRole('support'));

        $this->get('/admin/shoppers?q=asha')->assertRedirect('/admin/customers?q=asha')->assertStatus(301);
        $this->get('/admin/shoppers/abc')->assertRedirect('/admin/customers/abc');
        $this->get('/shoppers/abc')->assertRedirect('/admin/customers/abc');
    }
}
