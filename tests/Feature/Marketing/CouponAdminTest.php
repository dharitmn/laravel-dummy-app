<?php

namespace Tests\Feature\Marketing;

use App\Models\User;
use App\Modules\Marketing\Models\Coupon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\PlacesOrders;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 5 task 5.3: coupon admin screens (coupons.*).
 */
class CouponAdminTest extends TestCase
{
    use PlacesOrders, RefreshDatabase, SeedsRolesAndPermissions;

    private function asStaff(User $user): static
    {
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();

        return $this->actingAs($user, 'web');
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'code' => ' diwali10 ',
            'description' => 'Festival offer',
            'type' => 'percent',
            'value' => '10',
            'min_subtotal' => '500',
            'max_discount' => '200',
            'usage_limit' => '100',
            'per_customer_limit' => '1',
            'starts_at' => '2026-12-10T00:00',
            'ends_at' => '2026-12-20T23:59',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_only_coupon_staff_see_the_screens(): void
    {
        $this->asStaff($this->withRole('order-manager'))->get('/admin/coupons')->assertForbidden();
        $this->get('/admin/dashboard')->assertDontSee(route('coupons.index'));

        $this->asStaff($this->withRole('marketing'))->get('/admin/coupons')->assertOk()->assertSee('No coupons yet');
        $this->get('/admin/dashboard')->assertSee(route('coupons.index'));
    }

    public function test_marketing_creates_a_coupon_with_dates_in_store_time(): void
    {
        $this->asStaff($this->withRole('marketing'))
            ->post('/admin/coupons', $this->form())
            ->assertRedirect('/admin/coupons')
            ->assertSessionHas('success', 'Coupon DIWALI10 created.');

        $coupon = Coupon::query()->sole();
        $this->assertSame('DIWALI10', $coupon->code);
        $this->assertSame('200.00', $coupon->max_discount);
        // 10 Dec 00:00 in Asia/Kolkata is 9 Dec 18:30 UTC.
        $this->assertSame('2026-12-09 18:30:00', $coupon->starts_at->utc()->format('Y-m-d H:i:s'));

        $this->get('/admin/coupons')->assertSee('DIWALI10')->assertSee('10 Dec 2026, 00:00');
        $this->get("/admin/coupons/{$coupon->id}/edit")->assertOk()->assertSee('2026-12-10T00:00', false);
    }

    public function test_coupon_rules_are_validated(): void
    {
        Coupon::factory()->create(['code' => 'TAKEN']);
        $this->asStaff($this->withRole('marketing'));

        $this->post('/admin/coupons', $this->form(['code' => 'taken']))->assertSessionHasErrors('code');
        $this->post('/admin/coupons', $this->form(['code' => 'BAD CODE!']))->assertSessionHasErrors('code');
        $this->post('/admin/coupons', $this->form(['value' => '150']))->assertSessionHasErrors('value');
        $this->post('/admin/coupons', $this->form(['ends_at' => '2026-12-01T00:00']))->assertSessionHasErrors('ends_at');
        $this->assertSame(1, Coupon::query()->count());

        // Fixed coupons ignore the percentage cap.
        $this->post('/admin/coupons', $this->form(['code' => 'FLAT150', 'type' => 'fixed', 'value' => '150']))->assertSessionHasNoErrors();
        $this->assertNull(Coupon::query()->where('code', 'FLAT150')->sole()->max_discount);
    }

    public function test_a_used_coupon_cannot_be_deleted_but_can_be_deactivated(): void
    {
        Notification::fake();
        $this->setUpStore();
        $coupon = Coupon::factory()->create(['code' => 'TENOFF']);
        $this->placeOrder('cod', ['coupon_code' => 'TENOFF']);
        $unused = Coupon::factory()->create(['code' => 'UNUSED']);

        $this->asStaff($this->withRole('marketing'));

        $this->from('/admin/coupons')->delete("/admin/coupons/{$coupon->id}")
            ->assertRedirect('/admin/coupons')
            ->assertSessionHas('error', 'TENOFF has been used on 1 order. Deactivate it instead.');
        $this->assertModelExists($coupon);

        $this->put("/admin/coupons/{$coupon->id}", $this->form(['code' => 'TENOFF', 'starts_at' => '', 'ends_at' => '', 'is_active' => '0']))
            ->assertSessionHas('success', 'Coupon TENOFF updated.');
        $this->assertFalse($coupon->fresh()->is_active);

        $this->delete("/admin/coupons/{$unused->id}")->assertSessionHas('success', 'Coupon UNUSED deleted.');
        $this->assertModelMissing($unused);
    }
}
