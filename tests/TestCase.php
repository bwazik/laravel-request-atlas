<?php

namespace RequestAtlas\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use RequestAtlas\RequestAtlasServiceProvider;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [
            RequestAtlasServiceProvider::class,
        ];
    }

    protected function defineDatabaseMigrations()
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
    }
}
