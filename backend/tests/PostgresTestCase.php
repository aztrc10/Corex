<?php

namespace Tests;

use Illuminate\Foundation\Application;

/**
 * Runs against a real PostgreSQL database, for what SQLite in memory cannot prove: row locks held by
 * independent connections. Opt in by naming a disposable database in DB_TEST_PGSQL_DATABASE; the
 * other connection settings come from the pgsql connection in .env. Every test rebuilds its schema.
 */
abstract class PostgresTestCase extends TestCase
{
    public function createApplication(): Application
    {
        $database = env('DB_TEST_PGSQL_DATABASE');

        if (! $database) {
            $this->markTestSkipped('Set DB_TEST_PGSQL_DATABASE to run the PostgreSQL concurrency tests.');
        }

        $app = parent::createApplication();
        $app['config']->set('database.default', 'pgsql');
        $app['config']->set('database.connections.pgsql.database', $database);

        return $app;
    }
}
