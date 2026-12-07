<?php

namespace Tests\Feature\Report;

use App\Models\User;
use App\Modules\Order\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.6: commerce dashboard cards and the sales and GST report.
 */
class SalesReportTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpStore();
        Notification::fake();
        $this->manager = $this->withRole('order-manager');
    }

    private function staffApi(): static
    {
        return $this->actingAsStaffToken($this->manager);
    }

    private function asStaff(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->actingAs($user, 'web');
    }

    /**
     * 7 Dec 2026 (India): a shipped cash order, a paid online order refunded ₹100, a
     * cancelled order, an unpaid online order, and an order placed at 00:30 India time.
     *
     * @return array<string, Order>
     */
    private function trade(): array
    {
        $this->travelTo(Carbon::parse('2026-12-06 19:00', 'UTC')); // 00:30 on 7 Dec in India
        $early = $this->placeOrder('cod');

        $this->travelTo(Carbon::parse('2026-12-07 10:00', 'UTC'));
        $this->address->update(['recipient_name' => '=HYPERLINK("http://evil.example")']);
        $shipped = $this->placeOrder('cod');
        $this->staffApi()->postJson("/api/v1/admin/orders/{$shipped->uuid}/status", ['status' => 'shipped'])->assertOk();

        $paid = $this->placePaidOrder();
        $this->staffApi()->withHeaders(['Idempotency-Key' => 'report-refund-1'])
            ->postJson("/api/v1/admin/orders/{$paid->uuid}/refunds", ['amount' => '100.00', 'reason' => 'Late'])->assertCreated();

        $cancelled = $this->placeOrder('cod');
        $this->staffApi()->postJson("/api/v1/admin/orders/{$cancelled->uuid}/cancel", ['reason' => 'Test'])->assertOk();
        $unpaid = $this->placeOrder('online');

        // Five orders of 2 use all 10 units in stock; the cancelled order gives 2 back.
        return compact('early', 'shipped', 'paid', 'cancelled', 'unpaid');
    }

    public function test_the_report_counts_sales_refunds_and_gst_by_india_day(): void
    {
        $this->trade();

        $report = $this->asStaff($this->admin())->get('/admin/reports/sales?from=2026-12-01&to=2026-12-07')
            ->assertOk()
            ->assertSee('Sales report')
            ->assertViewHas('report')
            ->viewData('report');

        $this->assertSame(3, $report['totals']['orders']);
        $this->assertSame('3690.00', $report['totals']['sales']);
        $this->assertSame('100.00', $report['totals']['refunds']);
        $this->assertSame('3590.00', $report['totals']['net']);
        $this->assertSame('1230.00', $report['totals']['average_order']);
        $this->assertCount(7, $report['days']);
        $this->assertSame(['date' => '2026-12-07', 'orders' => 3, 'sales' => '3690.00', 'refunds' => '100.00', 'net' => '3590.00'], $report['days'][6]);
        $this->assertSame(0, $report['days'][5]['orders']);
        $this->assertSame([[
            'product_id' => $this->variant->product_id,
            'name' => $this->variant->product->name,
            'units' => 6,
            'sales' => '3540.00',
        ]], $report['top_products']);

        $gst = $report['gst'];
        $this->assertSame(1, $gst['invoices']);
        $this->assertSame('1050.00', $gst['taxable_value']);
        $this->assertSame('90.00', $gst['cgst']);
        $this->assertSame('90.00', $gst['sgst']);
        $this->assertSame('0.00', $gst['igst']);
        $this->assertSame([
            ['label' => '18% GST', 'taxable_value' => '1000.00', 'cgst' => '90.00', 'sgst' => '90.00', 'igst' => '0.00'],
            ['label' => 'Shipping', 'taxable_value' => '50.00', 'cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00'],
        ], $gst['by_rate']);
    }

    public function test_csv_exports_and_formula_text_is_neutralised(): void
    {
        ['shipped' => $shipped] = $this->trade();
        $this->asStaff($this->admin());

        $daily = $this->get('/admin/reports/sales/daily.csv?from=2026-12-06&to=2026-12-07')->assertOk();
        $this->assertStringContainsString('text/csv', $daily->headers->get('Content-Type'));
        $this->assertSame("date,orders,sales,refunds,net\n2026-12-06,0,0.00,0.00,0.00\n2026-12-07,3,3690.00,100.00,3590.00\n", $daily->streamedContent());

        $invoices = $this->get('/admin/reports/sales/invoices.csv?from=2026-12-07&to=2026-12-07')->assertOk()->streamedContent();
        $lines = explode("\n", trim($invoices));
        $this->assertCount(2, $lines);
        $this->assertStringStartsWith('invoice_number,invoice_date,order_number,buyer_name', $lines[0]);
        $this->assertStringContainsString($shipped->fresh()->invoice->number.',2026-12-07,'.$shipped->number, $lines[1]);
        $this->assertStringContainsString('"\'=HYPERLINK(""http://evil.example"")"', $lines[1]);
        $this->assertStringContainsString('24-Gujarat,intra,1050.00,90.00,90.00,0.00,1230.00', $lines[1]);
    }

    public function test_reports_need_reports_view_and_a_valid_period(): void
    {
        $this->asStaff($this->manager)->get('/admin/reports/sales')->assertForbidden();
        $this->get('/admin/reports/sales/invoices.csv')->assertForbidden();
        $this->get('/admin/dashboard')->assertDontSee(route('reports.sales'));

        $this->asStaff($this->admin());
        $this->get('/admin/dashboard')->assertSee(route('reports.sales'));
        $this->get('/admin/reports/sales')->assertOk();
        $this->from('/admin/reports/sales')->get('/admin/reports/sales?from=2026-12-07&to=2026-12-01')->assertSessionHasErrors('to');
        $this->from('/admin/reports/sales')->get('/admin/reports/sales?from=2025-01-01&to=2026-12-01')->assertSessionHasErrors('to');
        $this->from('/admin/reports/sales')->get('/admin/reports/sales?from=07-12-2026')->assertSessionHasErrors('from');
    }

    public function test_the_staff_api_returns_the_same_report(): void
    {
        $this->trade();
        $admin = $this->admin();

        $this->actingAsStaffToken($admin)->getJson('/api/v1/admin/reports/sales?from=2026-12-07&to=2026-12-07')
            ->assertOk()
            ->assertJsonPath('data.totals.sales', '3690.00')
            ->assertJsonPath('data.gst.invoices', 1)
            ->assertJsonPath('data.timezone', 'Asia/Kolkata');

        $this->actingAsStaffToken($admin)->getJson('/api/v1/admin/reports/sales?from=2026-12-07&to=2026-12-01')->assertUnprocessable();
        $this->actingAsStaffToken($this->manager)->getJson('/api/v1/admin/reports/sales')->assertForbidden();
    }

    public function test_the_dashboard_shows_today_to_order_staff_only(): void
    {
        $this->trade();

        $this->asStaff($this->withRole('support'))->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Orders today')
            ->assertSee('₹3,690.00')
            ->assertSee('To fulfil');

        $stats = $this->actingAsStaffToken($this->manager)->getJson('/api/v1/admin/dashboard')->assertOk()->json('data.stats.commerce');
        $this->assertSame(['orders_today' => 3, 'sales_today' => '3690.00', 'to_fulfil' => 2, 'awaiting_payment' => 1, 'failed_refunds' => 0], $stats);

        $this->asStaff($this->withRole('product-manager'))->get('/admin/dashboard')->assertOk()->assertDontSee('Orders today');
    }
}
