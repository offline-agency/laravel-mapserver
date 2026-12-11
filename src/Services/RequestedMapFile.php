<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;

/**
 * Resolves the mapfile an OGC request should be served from.
 *
 * If the map= query parameter is the absolute path of an existing .map file
 * inside the mapfile root, the request is served from that file. Otherwise
 * the default loader is used. Without an explicit root, the root is read from
 * mapserver.paths.mapfile_root (default /mapfiles) when the request is served,
 * as v0.0.7 did.
 *
 * @internal Shared by the OGC handlers of this package.
 */
final readonly class RequestedMapFile
{
    public function __construct(
        private ?string $mapfileRoot = null,
    ) {}

    /**
     * The canonical path of the mapfile requested with map=, or null when the
     * request does not name a valid mapfile inside the root. Nothing is parsed.
     */
    public function path(Request $request): ?string
    {
        $map = $request->query('map');
        $mapParam = is_string($map) ? trim($map) : '';
        $configured = config('mapserver.paths.mapfile_root', '/mapfiles');
        $rootReal = realpath($this->mapfileRoot ?? (is_string($configured) ? $configured : '/mapfiles'));
        $mapReal = realpath($mapParam);

        if (
            $mapParam === ''
            || $rootReal === false
            || $mapReal === false
            || ! str_ends_with($mapParam, '.map')
            || ! is_file($mapReal)
            || ! str_starts_with($mapReal, rtrim($rootReal, '/').'/')
        ) {
            return null;
        }

        return $mapReal;
    }

    /**
     * The loader that serves the request: a fresh loader for a valid map=,
     * otherwise the default one (any MapFileLoaderInterface implementation).
     */
    public function resolve(Request $request, MapFileLoaderInterface $default): MapFileLoaderInterface
    {
        $path = $this->path($request);

        return $path === null ? $default : (new MapFileLoader)->load($path);
    }

    /**
     * The MapScript map object of a loader. As in v0.0.7, any loader exposing
     * getMapObj() is accepted, not only this package's MapFileLoader.
     */
    public static function mapObj(MapFileLoaderInterface $loader): \mapObj
    {
        $map = method_exists($loader, 'getMapObj') ? $loader->getMapObj() : null;

        if (! $map instanceof \mapObj) {
            throw new \LogicException(sprintf(
                'OGC handlers need a loader whose getMapObj() returns the MapScript mapObj, %s given.',
                $loader::class,
            ));
        }

        return $map;
    }
}
