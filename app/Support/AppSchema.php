<?php

namespace App\Support;

/**
 * All tables owned by this API live in a dedicated SQL Server schema
 * (default "api") so they never collide with the existing database tables.
 */
final class AppSchema
{
    public static function name(): string
    {
        return config('database.app_schema', 'api');
    }

    /** Schema-qualified table name, e.g. "api.api_users". */
    public static function table(string $table): string
    {
        return self::name().'.'.$table;
    }
}
