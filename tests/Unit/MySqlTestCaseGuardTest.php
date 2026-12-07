<?php

namespace Tests\Unit;

use RuntimeException;
use Tests\MySqlTestCase;
use Tests\TestCase;

/**
 * The MySQL suite wipes its database on every run, so its guard must refuse any
 * connection that is not a MySQL database named *_testing (Phase 1 task 1.9).
 */
class MySqlTestCaseGuardTest extends TestCase
{
    public function test_the_mysql_suite_refuses_to_run_against_a_non_testing_database(): void
    {
        $suite = new class('guard') extends MySqlTestCase {};

        $runGuard = \Closure::bind(fn () => $this->beforeRefreshingDatabase(), $suite, MySqlTestCase::class);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('MySQL tests refused to run');

        // The default suite runs on SQLite, which the guard must reject.
        $runGuard();
    }
}
