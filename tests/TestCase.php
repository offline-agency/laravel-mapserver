<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Tests;

use OfflineAgency\LaravelMapserver\Facades\MapServer;
use OfflineAgency\LaravelMapserver\MapServerServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            MapServerServiceProvider::class,
        ];
    }

    protected function getPackageAliases($app): array
    {
        return [
            'MapServer' => MapServer::class,
        ];
    }
}
