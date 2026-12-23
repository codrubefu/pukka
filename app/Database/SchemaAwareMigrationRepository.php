<?php

namespace App\Database;

use App\Support\AppSchema;
use Illuminate\Database\Migrations\DatabaseMigrationRepository;
use InvalidArgumentException;

/**
 * The migrations table lives in the app schema (e.g. dbo.api_migrations), so the
 * schema has to exist before Laravel creates that table. Idempotent.
 */
class SchemaAwareMigrationRepository extends DatabaseMigrationRepository
{
    public function createRepository()
    {
        $schema = AppSchema::name();

        if (! preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,127}$/', $schema)) {
            throw new InvalidArgumentException("Invalid DB_APP_SCHEMA [{$schema}].");
        }

        $this->getConnection()->statement(
            "IF SCHEMA_ID(N'{$schema}') IS NULL EXEC(N'CREATE SCHEMA [{$schema}]')"
        );

        parent::createRepository();
    }
}
