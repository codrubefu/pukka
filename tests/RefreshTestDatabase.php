<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;

/**
 * RefreshDatabase + a safety net: refreshing wipes the database, so refuse to
 * do it anywhere but the throw-away docker test database.
 */
trait RefreshTestDatabase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase()
    {
        $connection = config('database.connections.'.config('database.default'));

        if (($connection['host'] ?? null) !== 'sqlserver-test' || ($connection['database'] ?? null) !== 'api_test') {
            throw new RuntimeException(sprintf(
                'Refusing to refresh database [%s] on host [%s]: tests must run against sqlserver-test/api_test.',
                $connection['database'] ?? '?',
                $connection['host'] ?? '?',
            ));
        }
    }
}
