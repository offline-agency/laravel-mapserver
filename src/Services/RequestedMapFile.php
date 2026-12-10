<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;

/**
 * Resolves the mapfile an OGC request should be served from.
 *
 * If the map= query parameter points to an existing .map file inside the
 * configured mapfile root, a fresh per-request loader is returned for that
 * file. Otherwise the default loader is used.
 *
 * @internal Shared by the OGC handlers of this package.
 */
final readonly class RequestedMapFile
{
    public function __construct(
        private string $mapfileRoot,
    ) {}

    public function resolve(Request $request, MapFileLoaderInterface $default): MapFileLoader
    {
        $map = $request->query('map');
        $mapParam = is_string($map) ? trim($map) : '';
        $rootReal = realpath($this->mapfileRoot);
        $mapReal = realpath($mapParam);

        if (
            $mapParam === ''
            || $rootReal === false
            || $mapReal === false
            || ! str_ends_with($mapParam, '.map')
            || ! is_file($mapReal)
            || ! str_starts_with($mapReal, rtrim($rootReal, '/').'/')
        ) {
            if (! $default instanceof MapFileLoader) {
                throw new \LogicException(sprintf(
                    'OGC handlers need a %s to reach the MapScript map object, %s given.',
                    MapFileLoader::class,
                    $default::class,
                ));
            }

            return $default;
        }

        return (new MapFileLoader)->load($mapReal);
    }
}
