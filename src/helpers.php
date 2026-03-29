<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\MapServerManager;

if (! function_exists('mapserver')) {
    function mapserver(?string $connection = null): MapServerManager
    {
        $manager = app(MapServerManager::class);

        if ($connection !== null) {
            $manager->connection($connection);
        }

        return $manager;
    }
}
