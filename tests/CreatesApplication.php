<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $app['db']->connection()->beforeExecuting(function ($query, $bindings, $connection) {
            if (preg_match('/^\s*(?:drop|truncate|delete|alter)\b/i', $query)
                && $connection->getPdo()->query('SELECT DATABASE()')->fetchColumn() !== 'dtc_testing') {
                throw new \RuntimeException('Destructive tests require the actual dtc_testing database.');
            }
        });

        return $app;
    }
}
