<?php

namespace App\Support;

/**
 * All tables owned by this API live in one SQL Server schema
 * (default "dbo") and carry the "api_" prefix, so they never collide with the
 * existing database tables.
 */
final class AppSchema
{
    public const TABLE_PREFIX = 'api_';

    public static function name(): string
    {
        return config('database.app_schema', 'dbo');
    }

    /** Schema-qualified, prefixed table name, e.g. "users" => "dbo.api_users". */
    public static function table(string $table): string
    {
        return self::name().'.'.self::TABLE_PREFIX.$table;
    }
}
