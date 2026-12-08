<?php

namespace Tests\Feature\Storefront;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\TestCase;

/**
 * Phase 6.6: storefront account pages (decision D10): profile, password, address book,
 * order history, order detail, cancellation and invoice download. Same services as the API.
 */
class AccountPagesTest extends TestCase
{
    use PlacesOrders;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpStore();
        Notification::fake();
    }

    private function signIn(?ShopperAccount $shopper = null): static
    {
        return $this->actingAs($shopper ?? $this->shopper, 'customer');
    }

    private function addressForm(array $overrides = []): array
    {
        return [
            'recipient_name' => 'Asha Patel', 'phone' => '9876543210', 'line1' => '12 MG Road',
            'city' => 'Pune', 'state_code' => '27', 'postal_code' => '411001', ...$overrides,
        ];
    }

    public function test_every_account_page_needs_a_shopper_sign_in(): void
    {
        foreach (['/account', '/account/profile', '/account/addresses', '/account/addresses/create', '/account/orders'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_the_overview_lists_recent_orders(): void
    {
        $order = $this->placeOrder();

        $this->signIn()->get('/account')->assertOk()
            ->assertSee('Recent orders')
            ->assertSee($order->number)
            ->assertSee('href="'.route('shop.account.orders.show', $order->uuid).'"', false);
    }

    public function test_a_shopper_updates_the_profile(): void
    {
        $this->signIn()->get('/account/profile')->assertOk()->assertSee($this->shopper->email);

        $this->put('/account/profile', ['name' => 'Asha P', 'phone' => '9876500000'])
            ->assertRedirect('/account/profile')
            ->assertSessionHas('success', 'Profile updated.');

        $this->assertSame('Asha P', $this->shopper->fresh()->name);
        $this->assertSame('9876500000', $this->shopper->fresh()->phone);

        $this->from('/account/profile')->put('/account/profile', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_changing_the_password_checks_the_current_one_and_signs_out_the_app(): void
    {
        $this->shopper->createToken('phone');

        $this->signIn()->from('/account/profile')->put('/account/password', [
            'current_password' => 'wrong', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123',
        ])->assertSessionHasErrors('current_password');

        $this->put('/account/password', [
            'current_password' => 'password', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123',
        ])->assertRedirect('/account/profile')->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-pass-123', $this->shopper->fresh()->password));
        $this->assertSame(0, $this->shopper->tokens()->count());
        $this->assertAuthenticatedAs($this->shopper, 'customer');
    }

    public function test_a_shopper_manages_the_address_book(): void
    {
        $this->signIn()->get('/account/addresses')->assertOk()->assertSee($this->address->recipient_name);
        $this->get('/account/addresses/create')->assertOk()->assertSee('Add address');

        $this->post('/account/addresses', $this->addressForm(['is_default_shipping' => '1']))
            ->assertRedirect('/account/addresses')
            ->assertSessionHas('success', 'Address saved.');
        $new = ShopperAddress::query()->where('city', 'Pune')->sole();
        $this->assertTrue($new->is_default_shipping);
        $this->assertFalse($this->address->fresh()->is_default_shipping);

        $this->get(route('shop.account.addresses.edit', $new))->assertOk()->assertSee('value="12 MG Road"', false);
        $this->put(route('shop.account.addresses.update', $new), $this->addressForm(['city' => 'Mumbai', 'is_default_shipping' => '0']))
            ->assertRedirect('/account/addresses');
        $this->assertSame('Mumbai', $new->fresh()->city);
        // The default stays until another address is made the default.
        $this->assertTrue($new->fresh()->is_default_shipping);

        $this->from('/account/addresses/create')->post('/account/addresses', $this->addressForm(['postal_code' => '12']))
            ->assertSessionHasErrors('postal_code');

        $this->delete(route('shop.account.addresses.destroy', $new))->assertRedirect('/account/addresses');
        $this->assertSoftDeleted($new);
        $this->assertTrue($this->address->fresh()->is_default_shipping);
    }

    public function test_another_shoppers_address_is_not_found(): void
    {
        $other = ShopperAccount::factory()->create();
        $theirs = ShopperAddress::factory()->for($other, 'shopper')->create();

        $this->signIn();
        $this->get(route('shop.account.addresses.edit', $theirs))->assertNotFound();
        $this->put(route('shop.account.addresses.update', $theirs), $this->addressForm())->assertNotFound();
        $this->delete(route('shop.account.addresses.destroy', $theirs))->assertNotFound();
        $this->assertNotSoftDeleted($theirs);
    }

    public function test_order_history_and_detail_with_timeline(): void
    {
        $order = $this->placeOrder();

        $this->signIn()->get('/account/orders')->assertOk()
            ->assertSee($order->number)
            ->assertSee('₹'.number_format((float) $order->grand_total, 2));

        $this->get(route('shop.account.orders.show', $order->uuid))->assertOk()
            ->assertSee('Order '.$order->number)
            ->assertSee('Order timeline')
            ->assertSee('Confirmed')
            ->assertSee('Cash on delivery')
            ->assertSee($this->address->recipient_name)
            ->assertSee('Cancel this order')
            ->assertDontSee('Download invoice');
    }

    public function test_order_times_are_shown_in_the_shop_time_zone(): void
    {
        config(['shop.timezone' => 'Asia/Kolkata']);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-08 04:36:00', 'UTC'));
        $order = $this->placeOrder();

        // 04:36 UTC is 10:06 in India.
        $this->signIn()->get(route('shop.account.orders.show', $order->uuid))
            ->assertSee('8 Dec 2026, 10:06 am')
            ->assertDontSee('4:36 am');
    }

    public function test_a_shopper_cancels_an_order_and_stock_returns(): void
    {
        $order = $this->placeOrder();
        [$onHandBefore] = $this->stock();

        $this->signIn()->post(route('shop.account.orders.cancel', $order->uuid), ['reason' => 'Ordered by mistake'])
            ->assertRedirect(route('shop.account.orders.show', $order->uuid))
            ->assertSessionHas('success', 'Order cancelled.');

        $this->assertSame('cancelled', $order->fresh()->status->value);
        $this->assertSame($onHandBefore + 2, $this->stock()[0]);

        $this->get(route('shop.account.orders.show', $order->uuid))->assertOk()
            ->assertSee('Ordered by mistake')
            ->assertDontSee('Cancel this order');

        // Twice: refused with an error toast.
        $this->from(route('shop.account.orders.show', $order->uuid))
            ->post(route('shop.account.orders.cancel', $order->uuid))
            ->assertSessionHas('error', 'This order is already cancelled.');
    }

    public function test_cancelling_a_paid_order_starts_a_refund(): void
    {
        $order = $this->placePaidOrder();

        $this->signIn()->post(route('shop.account.orders.cancel', $order->uuid))
            ->assertSessionHas('success', 'Order cancelled. Your refund has been started.');
    }

    public function test_an_unpaid_online_order_offers_payment(): void
    {
        $order = $this->placeOrder('online');

        $this->signIn()->get(route('shop.account.orders.show', $order->uuid))->assertOk()
            ->assertSee('href="'.route('shop.checkout.pay', $order->uuid).'"', false);
    }

    public function test_the_invoice_opens_through_a_signed_link_once_issued(): void
    {
        $order = $this->placeOrder();

        $this->signIn()->from(route('shop.account.orders.show', $order->uuid))
            ->get(route('shop.account.orders.invoice', $order->uuid))
            ->assertSessionHas('error', 'This order has no invoice yet. It is issued when the order ships.');

        $invoice = app(InvoiceService::class)->issue($order);

        $this->get(route('shop.account.orders.show', $order->uuid))->assertOk()->assertSee('Download invoice '.$invoice->number);

        $location = $this->get(route('shop.account.orders.invoice', $order->uuid))->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('/invoices/'.$invoice->uuid, $location);
        $this->assertStringContainsString('signature=', $location);
        $this->get($location)->assertOk()->assertSee($invoice->number);
    }

    public function test_another_shoppers_orders_are_not_found(): void
    {
        $order = $this->placeOrder();
        $other = ShopperAccount::factory()->create();

        $this->signIn($other);
        $this->get('/account/orders')->assertOk()->assertDontSee($order->number);
        $this->get(route('shop.account.orders.show', $order->uuid))->assertNotFound();
        $this->post(route('shop.account.orders.cancel', $order->uuid))->assertNotFound();
        $this->get(route('shop.account.orders.invoice', $order->uuid))->assertNotFound();
        $this->assertSame('confirmed', $order->fresh()->status->value);
    }
}
