<?php

namespace Tests\Feature\Catalog;

use App\Modules\Catalog\Models\HsnCode;
use App\Modules\Catalog\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsRolesAndPermissions;
use Tests\TestCase;

/**
 * Phase 2 task 2.1: HSN codes and GST rates (decision D6).
 */
class HsnCodeTest extends TestCase
{
    use RefreshDatabase, SeedsRolesAndPermissions;

    public function test_an_admin_creates_an_hsn_code_with_its_gst_rate(): void
    {
        $this->actingAs($this->admin())
            ->post('/catalog/hsn-codes', ['code' => ' 6109 ', 'description' => 'T-shirts, knitted', 'gst_rate' => '5', 'is_active' => '1'])
            ->assertRedirect('/catalog/hsn-codes')
            ->assertSessionHasNoErrors();

        $hsn = HsnCode::query()->sole();
        $this->assertSame('6109', $hsn->code);
        $this->assertSame('5.00', $hsn->gst_rate);
        $this->assertTrue($hsn->is_active);
    }

    public function test_invalid_codes_and_rates_are_rejected(): void
    {
        $this->actingAs($this->admin());

        $this->post('/catalog/hsn-codes', ['code' => '123', 'description' => 'x', 'gst_rate' => '5'])
            ->assertSessionHasErrors('code');
        $this->post('/catalog/hsn-codes', ['code' => '61AB', 'description' => 'x', 'gst_rate' => '5'])
            ->assertSessionHasErrors('code');
        $this->post('/catalog/hsn-codes', ['code' => '6109', 'description' => 'x', 'gst_rate' => '101'])
            ->assertSessionHasErrors('gst_rate');
        $this->post('/catalog/hsn-codes', ['code' => '6109', 'description' => 'x', 'gst_rate' => '-1'])
            ->assertSessionHasErrors('gst_rate');
        $this->post('/catalog/hsn-codes', ['code' => '6109', 'description' => 'x', 'gst_rate' => '5.125'])
            ->assertSessionHasErrors('gst_rate');

        $this->assertSame(0, HsnCode::query()->count());
    }

    public function test_any_rate_from_zero_to_one_hundred_is_accepted(): void
    {
        $this->actingAs($this->admin());

        foreach (['0', '0.25', '3', '40'] as $i => $rate) {
            $this->post('/catalog/hsn-codes', ['code' => '710'.$i, 'description' => 'x', 'gst_rate' => $rate])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(4, HsnCode::query()->count());
    }

    public function test_codes_are_unique(): void
    {
        HsnCode::factory()->create(['code' => '6109']);

        $this->actingAs($this->admin())
            ->post('/catalog/hsn-codes', ['code' => '6109', 'description' => 'Again', 'gst_rate' => '5'])
            ->assertSessionHasErrors('code');
    }

    public function test_the_rate_can_be_changed(): void
    {
        $hsn = HsnCode::factory()->create(['code' => '6109', 'gst_rate' => '5.00']);

        $this->actingAs($this->admin())
            ->put("/catalog/hsn-codes/{$hsn->id}", ['code' => '6109', 'description' => 'T-shirts', 'gst_rate' => '12', 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame('12.00', $hsn->fresh()->gst_rate);
    }

    public function test_a_used_code_cannot_be_deleted_but_an_unused_one_can(): void
    {
        $used = HsnCode::factory()->create();
        Product::factory()->withVariant()->create(['hsn_code_id' => $used->id]);
        $unused = HsnCode::factory()->create();

        $this->actingAs($this->admin());

        $this->delete("/catalog/hsn-codes/{$used->id}")->assertSessionHas('error');
        $this->assertModelExists($used);

        $this->delete("/catalog/hsn-codes/{$unused->id}")->assertSessionHas('success');
        $this->assertModelMissing($unused);
    }

    public function test_the_list_shows_codes_with_their_rates(): void
    {
        HsnCode::factory()->create(['code' => '6109', 'description' => 'T-shirts', 'gst_rate' => '5.00']);

        $this->actingAs($this->admin())->get('/catalog/hsn-codes')
            ->assertOk()
            ->assertSee('6109')
            ->assertSee('5%');
    }
}
