<?php

namespace Tests\Feature\Order;

use App\Models\User;
use App\Modules\Order\Models\Invoice;
use App\Modules\Order\Models\InvoiceSequence;
use App\Modules\Order\Models\Order;
use App\Modules\Order\Services\InvoiceService;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.5: GST invoices (decision D8).
 */
class InvoiceTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    private ?User $manager = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();
        app(SettingsService::class)->update([
            'store.legal_name' => 'Acme Retail Pvt Ltd',
            'store.gstin' => '24AAACA1234A1Z5',
            'store.address' => "12 MG Road\nAhmedabad 380001",
            'tax.shipping_gst_rate' => '18',
        ]);
    }

    private function ship(Order $order, array $extra = []): void
    {
        $this->actingAsStaffToken($this->manager ??= $this->withRole('order-manager'))
            ->postJson("/api/v1/admin/orders/{$order->uuid}/status", ['status' => 'shipped'] + $extra)
            ->assertOk();
    }

    public function test_financial_years_run_april_to_march_in_india_time(): void
    {
        $this->assertSame('2627', InvoiceService::financialYear(Carbon::parse('2026-04-01 00:00', 'Asia/Kolkata')));
        $this->assertSame('2526', InvoiceService::financialYear(Carbon::parse('2026-03-31 23:59', 'Asia/Kolkata')));
        // 31 March 19:00 UTC is already 1 April in India.
        $this->assertSame('2627', InvoiceService::financialYear(Carbon::parse('2026-03-31 19:00', 'UTC')));
        $this->assertSame('9900', InvoiceService::financialYear(Carbon::parse('2099-12-01', 'UTC')));
    }

    public function test_shipping_an_order_issues_one_invoice_with_the_next_number(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'UTC'));
        $first = $this->placeOrder('cod');
        $second = $this->placeOrder('cod');
        $this->assertNull($first->invoice);

        $this->ship($second);
        $this->ship($first);

        $this->assertSame('INV-2627-000001', $second->fresh()->invoice->number);
        $invoice = $first->fresh()->invoice;
        $this->assertSame('INV-2627-000002', $invoice->number);
        $this->assertLessThanOrEqual(16, strlen($invoice->number));
        $this->assertSame('2627', $invoice->financial_year);
        $this->assertSame(2, $invoice->sequence);
        $this->assertSame('24AAACA1234A1Z5', $invoice->seller['gstin']);
        $this->assertSame($this->address->line1, $invoice->buyer['shipping_address']['line1']);
        $this->assertSame($first->fresh()->grand_total, $invoice->grand_total);

        // Later moves keep the same invoice.
        $this->actingAsStaffToken($this->manager)->postJson("/api/v1/admin/orders/{$first->uuid}/status", ['status' => 'delivered'])->assertOk();
        $this->assertSame(2, Invoice::query()->count());
        $this->assertSame(2, InvoiceSequence::query()->sole()->last_number);
    }

    public function test_the_counter_restarts_on_1_april_and_follows_the_prefix_setting(): void
    {
        $this->travelTo(Carbon::parse('2027-03-31 18:00', 'UTC')); // 23:30 in India
        $march = $this->placeOrder('cod');
        $this->ship($march);

        $this->travelTo(Carbon::parse('2027-03-31 18:31', 'UTC')); // 00:01 on 1 April in India
        app(SettingsService::class)->update(['invoice.prefix' => 'AC']);
        $april = $this->placeOrder('cod');
        $this->ship($april);

        $this->assertSame('INV-2627-000001', $march->fresh()->invoice->number);
        $this->assertSame('AC-2728-000001', $april->fresh()->invoice->number);
    }

    public function test_a_failed_ship_leaves_no_invoice_and_no_gap(): void
    {
        $order = $this->placeOrder('cod');

        // Shipping an order that is not ready is refused; no number is taken.
        $this->actingAsStaffToken($this->manager ??= $this->withRole('order-manager'))
            ->postJson("/api/v1/admin/orders/{$order->uuid}/status", ['status' => 'cancelled'])->assertOk();
        $this->actingAsStaffToken($this->manager)
            ->postJson("/api/v1/admin/orders/{$order->uuid}/status", ['status' => 'shipped'])->assertUnprocessable();

        $this->assertSame(0, Invoice::query()->count());

        $next = $this->placeOrder('cod');
        $this->ship($next);
        $this->assertStringEndsWith('-000001', $next->fresh()->invoice->number);
    }

    public function test_the_invoice_document_adds_up_and_includes_shipping(): void
    {
        app(SettingsService::class)->update(['tax.shipping_sac_code' => '996812']);
        $order = $this->placeOrder('cod');
        $this->ship($order);

        $document = app(InvoiceService::class)->document($order->fresh()->invoice);

        $this->assertTrue($document['intra_state']);
        $this->assertSame('Gujarat', $document['place_of_supply']['state_name']);
        $this->assertCount(2, $document['lines']);
        $shipping = $document['lines'][1];
        $this->assertSame('996812', $shipping['hsn_sac']);
        $this->assertSame('50.00', $shipping['taxable_value']);
        $this->assertSame('4.50', $shipping['cgst']);
        $this->assertSame('4.50', $shipping['sgst']);
        $this->assertSame('59.00', $shipping['total']);

        $sum = fn (string $key) => number_format(array_sum(array_map(fn ($line) => (float) $line[$key], $document['lines'])), 2, '.', '');
        $this->assertSame($document['totals']['taxable_value'], $sum('taxable_value'));
        $this->assertSame($document['totals']['cgst'], $sum('cgst'));
        $this->assertSame($document['totals']['grand_total'], $sum('total'));
    }

    public function test_staff_open_the_printable_invoice_from_the_order_page(): void
    {
        $order = $this->placeOrder('cod');
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $support = $this->withRole('support');

        $this->actingAs($support, 'web')->get("/admin/orders/{$order->uuid}/invoice")->assertNotFound();

        $this->ship($order);
        $number = $order->fresh()->invoice->number;
        $this->app['auth']->forgetGuards();

        $this->actingAs($support, 'web')->get("/admin/orders/{$order->uuid}")->assertSee("Invoice {$number}");
        $this->get("/admin/orders/{$order->uuid}/invoice")
            ->assertOk()
            ->assertSee('Tax invoice')
            ->assertSee($number)
            ->assertSee('Acme Retail Pvt Ltd')
            ->assertSee('24AAACA1234A1Z5')
            ->assertSee('Gujarat (24)')
            ->assertSee('CGST');

        $this->actingAs($this->withRole('marketing'), 'web')->get("/admin/orders/{$order->uuid}/invoice")->assertForbidden();
    }

    public function test_shoppers_get_their_own_invoice_and_a_signed_download_link(): void
    {
        $order = $this->placeOrder('cod');

        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/orders/{$order->uuid}/invoice")
            ->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'This order has no invoice yet. It is issued when the order ships.');
        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/orders/{$order->uuid}")->assertJsonPath('data.invoice_number', null);

        $this->ship($order);
        $number = $order->fresh()->invoice->number;

        $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/orders/{$order->uuid}")->assertJsonPath('data.invoice_number', $number);
        $response = $this->actingAsShopperToken($this->shopper)->getJson("/api/v1/orders/{$order->uuid}/invoice")
            ->assertOk()
            ->assertJsonPath('data.number', $number)
            ->assertJsonPath('data.totals.grand_total', $order->fresh()->grand_total)
            ->assertJsonPath('data.seller.gstin', '24AAACA1234A1Z5')
            ->assertJsonCount(2, 'data.lines');

        $url = $response->json('data.download_url');
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->get($url)->assertOk()->assertSee($number);
        $this->get(preg_replace('/signature=[^&]+/', 'signature=forged', $url))->assertForbidden();

        $this->travel(31)->minutes();
        $this->get($url)->assertForbidden();

        // Another shopper cannot see it.
        $other = \App\Modules\Account\Models\ShopperAccount::factory()->create();
        $this->actingAsShopperToken($other)->getJson("/api/v1/orders/{$order->uuid}/invoice")->assertNotFound();
    }

    public function test_the_staff_api_returns_the_invoice(): void
    {
        $order = $this->placeOrder('cod');

        $this->actingAsStaffToken($this->manager ??= $this->withRole('order-manager'))->getJson("/api/v1/admin/orders/{$order->uuid}/invoice")
            ->assertNotFound()
            ->assertJsonPath('message', 'This order has no invoice yet. It is issued when the order ships.');

        $this->ship($order);

        $this->actingAsStaffToken($this->manager)->getJson("/api/v1/admin/orders/{$order->uuid}/invoice")
            ->assertOk()
            ->assertJsonPath('data.number', $order->fresh()->invoice->number);
        $this->actingAsStaffToken($this->manager)->getJson("/api/v1/admin/orders/{$order->uuid}")
            ->assertJsonPath('data.invoice_number', $order->fresh()->invoice->number);
    }

    public function test_shipped_orders_without_an_invoice_get_one_from_the_command(): void
    {
        $older = $this->placeOrder('cod');
        $newer = $this->placeOrder('cod');
        $this->ship($older);
        $this->ship($newer);
        // As if both shipped before invoices existed.
        DB::table('invoices')->delete();
        DB::table('invoice_sequences')->delete();
        $pending = $this->placeOrder('cod');

        $this->artisan('invoices:issue-missing')->expectsOutput('2 invoices issued.')->assertSuccessful();
        $this->artisan('invoices:issue-missing')->expectsOutput('0 invoices issued.')->assertSuccessful();

        $this->assertStringEndsWith('-000001', $older->fresh()->invoice->number);
        $this->assertStringEndsWith('-000002', $newer->fresh()->invoice->number);
        $this->assertNull($pending->fresh()->invoice);
    }

    public function test_the_prefix_setting_is_limited_to_four_characters(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $this->actingAs($this->admin(), 'web');

        $this->put('/admin/settings', ['settings' => ['invoice.prefix' => 'TOOLONG']])->assertSessionHasErrors('settings.invoice.prefix');
        $this->put('/admin/settings', ['settings' => ['invoice.prefix' => 'ab1']])->assertSessionHasNoErrors();
        $this->assertSame('AB1', app(SettingsService::class)->get('invoice.prefix'));
    }
}
