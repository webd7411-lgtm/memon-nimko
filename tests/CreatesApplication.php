<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $connection = (string) config('database.default');
        $database = (string) config("database.connections.{$connection}.database");
        $isSafeTestDb = ($connection === 'sqlite' && $database === ':memory:')
            || str_ends_with(strtolower($database), '_test');

        if (!$isSafeTestDb) {
            throw new \RuntimeException(
                "BLOCKED: Refusing to run tests against non-test database [{$connection}:{$database}]. " .
                "Use sqlite :memory: or a *_test database (and clear config cache if cached)."
            );
        }

        return $app;
    }
}
