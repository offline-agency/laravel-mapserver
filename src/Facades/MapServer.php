<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Facades;

use Illuminate\Support\Facades\Facade;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\MapServerManager;

/**
 * @method static MapServerManager connection(?string $name = null)
 * @method static MapRendererInterface renderer(?string $connection = null)
 * @method static LayerManagerInterface layers(?string $connection = null)
 * @method static MapFileLoaderInterface loader(?string $connection = null)
 * @method static MapIntrospectorInterface introspector(?string $connection = null)
 * @method static string getDefaultConnection()
 *
 * @see MapServerManager
 */
final class MapServer extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'mapserver';
    }
}
