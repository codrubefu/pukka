<?php

namespace App\Models\Concerns;

use App\Support\AppSchema;

/**
 * For models whose table is created by this API's migrations: the table is
 * resolved inside the app schema with the "api_" prefix (e.g. "dbo.api_users").
 *
 * Models mapped onto EXISTING tables of the database should NOT use this
 * trait; set `$table = 'dbo.ExistingTable'` on them instead.
 */
trait UsesAppSchema
{
    public function getTable(): string
    {
        $table = parent::getTable();

        return str_contains($table, '.') ? $table : AppSchema::table($table);
    }
}
