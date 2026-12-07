<?php

namespace Tests;

use App\Modules\Shared\Enums\TokenAudience;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Authenticate API requests as a staff user holding a staff-ability token,
     * the same shape the staff login endpoint issues.
     *
     * @param  list<string>|null  $abilities  override to test ability checks
     */
    protected function actingAsStaffToken(Authenticatable $user, ?array $abilities = null): static
    {
        Sanctum::actingAs($user, $abilities ?? [TokenAudience::Staff->value]);

        return $this;
    }

    /**
     * Authenticate API requests as a shopper holding a shopper-ability token.
     *
     * @param  list<string>|null  $abilities  override to test ability checks
     */
    protected function actingAsShopperToken(Authenticatable $shopper, ?array $abilities = null): static
    {
        Sanctum::actingAs($shopper, $abilities ?? [TokenAudience::Shopper->value]);

        return $this;
    }
}
