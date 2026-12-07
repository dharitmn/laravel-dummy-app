<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Base class for tests in tests/MySql, run with phpunit.mysql.xml
 * (composer test-mysql). These tests need real MySQL behaviour such as row
 * locks, which SQLite ignores.
 */
abstract class MySqlTestCase extends TestCase
{
    use RefreshDatabase;

    /**
     * RefreshDatabase drops every table before migrating. Refuse to touch any
     * database that is not MySQL or whose name does not end in "_testing".
     */
    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        $database = (string) $connection->getDatabaseName();

        if ($connection->getDriverName() !== 'mysql' || ! str_ends_with($database, '_testing')) {
            throw new RuntimeException(
                "MySQL tests refused to run against [{$connection->getDriverName()}:{$database}]. ".
                'Run them with phpunit.mysql.xml and a database whose name ends in _testing.'
            );
        }
    }
}
