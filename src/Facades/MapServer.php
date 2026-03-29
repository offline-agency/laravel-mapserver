<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \OfflineAgency\LaravelMapserver\MapServerManager
 */
final class MapServer extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'mapserver';
    }
}
