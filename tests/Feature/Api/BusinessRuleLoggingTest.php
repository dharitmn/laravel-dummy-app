<?php

namespace Tests\Feature\Api;

use App\Modules\Order\Exceptions\OrderRuleViolation;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Tests\TestCase;

/**
 * K34: refused business rules are answers, not errors, so they are not reported.
 */
class BusinessRuleLoggingTest extends TestCase
{
    public function test_business_rule_violations_are_not_reported(): void
    {
        $handler = $this->app->make(ExceptionHandler::class);

        $this->assertFalse($handler->shouldReport(new OrderRuleViolation('This order can no longer be cancelled.')));
        $this->assertTrue($handler->shouldReport(new \RuntimeException('A real failure.')));
    }
}
