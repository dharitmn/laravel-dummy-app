<?php

namespace Tests\Feature\Account;

use App\Modules\Account\Models\ShopperAccount;
use App\Modules\Account\Models\ShopperAddress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Phase 4 task 4.1: the shopper address book.
 */
class ShopperAddressTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'recipient_name' => 'Asha Patel',
            'phone' => '+91 98765 43210',
            'line1' => '12 Ashram Road',
            'city' => 'Ahmedabad',
            'state_code' => '24',
            'postal_code' => '380009',
        ], $overrides);
    }

    public function test_the_first_address_becomes_both_defaults(): void
    {
        $shopper = ShopperAccount::factory()->create();

        $this->actingAsShopperToken($shopper)
            ->postJson('/api/v1/addresses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.phone', '9876543210')
            ->assertJsonPath('data.is_default_shipping', true)
            ->assertJsonPath('data.is_default_billing', true);

        $this->assertSame(1, $shopper->addresses()->count());
    }

    public function test_a_new_default_replaces_the_old_one(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $client = $this->actingAsShopperToken($shopper);

        $client->postJson('/api/v1/addresses', $this->payload())->assertCreated();
        $second = $client->postJson('/api/v1/addresses', $this->payload([
            'label' => 'Office', 'is_default_shipping' => true,
        ]))->assertCreated()->json('data.id');

        $defaults = $shopper->addresses()->where('is_default_shipping', true)->pluck('uuid')->all();
        $this->assertSame([$second], $defaults);
        // Billing default stays on the first address.
        $this->assertSame(1, $shopper->addresses()->where('is_default_billing', true)->count());
        $this->assertNotSame($second, $shopper->addresses()->where('is_default_billing', true)->value('uuid'));
    }

    public function test_the_only_default_cannot_be_switched_off(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $address = ShopperAddress::factory()->for($shopper, 'shopper')->create([
            'is_default_shipping' => true, 'is_default_billing' => true,
        ]);

        $this->actingAsShopperToken($shopper)
            ->putJson("/api/v1/addresses/{$address->uuid}", $this->payload(['is_default_shipping' => false]))
            ->assertOk()
            ->assertJsonPath('data.is_default_shipping', true);
    }

    public function test_deleting_the_default_moves_it_to_another_address(): void
    {
        $shopper = ShopperAccount::factory()->create();
        $client = $this->actingAsShopperToken($shopper);
        $first = $client->postJson('/api/v1/addresses', $this->payload())->json('data.id');
        $second = $client->postJson('/api/v1/addresses', $this->payload(['label' => 'Office']))->json('data.id');

        $client->deleteJson("/api/v1/addresses/{$first}")->assertOk();

        $remaining = ShopperAddress::query()->where('uuid', $second)->sole();
        $this->assertTrue($remaining->is_default_shipping);
        $this->assertTrue($remaining->is_default_billing);
        $this->assertSoftDeleted('shopper_addresses', ['uuid' => $first]);
    }

    public function test_a_shopper_lists_only_their_own_addresses(): void
    {
        $shopper = ShopperAccount::factory()->create();
        ShopperAddress::factory()->for($shopper, 'shopper')->count(2)->create();
        ShopperAddress::factory()->create();

        $this->actingAsShopperToken($shopper)
            ->getJson('/api/v1/addresses')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_another_shoppers_address_answers_not_found(): void
    {
        $other = ShopperAddress::factory()->create();
        $client = $this->actingAsShopperToken(ShopperAccount::factory()->create());

        $client->putJson("/api/v1/addresses/{$other->uuid}", $this->payload())->assertNotFound();
        $client->deleteJson("/api/v1/addresses/{$other->uuid}")->assertNotFound();

        $this->assertNotSoftDeleted('shopper_addresses', ['id' => $other->id]);
    }

    public function test_indian_address_rules_are_enforced(): void
    {
        $client = $this->actingAsShopperToken(ShopperAccount::factory()->create());

        $client->postJson('/api/v1/addresses', $this->payload([
            'phone' => '12345', 'postal_code' => '012345', 'state_code' => '99',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['phone', 'postal_code', 'state_code']);

        // A Maharashtra GSTIN on a Gujarat address.
        $client->postJson('/api/v1/addresses', $this->payload(['gstin' => '27AAPFU0939F1ZV']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gstin');

        $client->postJson('/api/v1/addresses', $this->payload(['gstin' => '24aapfu0939f1zv']))
            ->assertCreated()
            ->assertJsonPath('data.gstin', '24AAPFU0939F1ZV');
    }

    public function test_addresses_need_a_shopper_token(): void
    {
        $this->getJson('/api/v1/addresses')->assertUnauthorized();

        $this->actingAsStaffToken(\App\Models\User::factory()->create())
            ->getJson('/api/v1/addresses')
            ->assertForbidden();
    }
}
