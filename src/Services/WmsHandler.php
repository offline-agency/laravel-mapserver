<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;
use OfflineAgency\LaravelMapserver\Support\RequestedResolution;

final class WmsHandler implements OgcHandlerInterface
{
    public function __construct(
        private readonly MapFileLoaderInterface $loader,
        private readonly OgcRequestFactory $requestFactory,
        private readonly WmsGetMapTileCache $tileCache,
        private readonly string $cacheControlDirective = 'public',
    ) {}

    public function service(): OgcService
    {
        return OgcService::Wms;
    }

    public function handleRequest(Request $request): Response
    {
        $start = microtime(true);
        $successful = false;

        try {
            $response = $this->dispatch($request);
            $successful = true;

            return $response;
        } finally {
            OgcRequestHandled::dispatch(
                OgcService::Wms,
                strtoupper((string) $request->query('REQUEST', '')),
                (microtime(true) - $start) * 1000,
                $successful,
            );
        }
    }

    /**
     * Dispatch an OGC WMS request through MapServer's owsDispatch.
     *
     * Warning: msIO_* functions use global state and are NOT thread-safe.
     * Do not use with Swoole/Octane/FrankenPHP.
     */
    private function dispatch(Request $request): Response
    {
        $cacheable = $this->tileCache->isCacheable($request);

        if ($cacheable) {
            $cached = $this->tileCache->get($request);

            if ($cached !== null) {
                return $this->tileResponse($cached['body'], $cached['contentType'], $cacheable);
            }
        }

        $loader = $this->resolveLoader($request);
        $map = $loader->getMapObj();
        $owsRequest = $this->requestFactory->fromHttpRequest($request);

        // MapServer's WMS dispatch does not read MAP_RESOLUTION (nor DPI / FORMAT_OPTIONS): a print asking for
        // 200 DPI got the mapfile's own RESOLUTION. Apply it to the map object, and put it back afterwards: the
        // default loader's map is shared by every request.
        $previousResolution = null;
        $requestedResolution = RequestedResolution::fromRequest($request);

        if ($requestedResolution !== null) {
            $previousResolution = $map->resolution; // @phpstan-ignore-line
            $map->resolution = $requestedResolution; // @phpstan-ignore-line
        }

        msIO_installStdoutToBuffer(); // @phpstan-ignore-line

        try {
            $status = $map->OWSDispatch($owsRequest); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            msIO_resetHandlers(); // @phpstan-ignore-line

            throw RenderException::fromMapScript($e->getMessage());
        } finally {
            if ($previousResolution !== null) {
                $map->resolution = $previousResolution; // @phpstan-ignore-line
            }
        }

        $contentType = msIO_stripStdoutBufferContentType() ?: 'application/xml'; // @phpstan-ignore-line
        // WMS GetMap returns binary images (PNG/JPEG); getStdoutBufferString() would
        // truncate at the first null byte. getStdoutBufferBytes() is binary-safe and
        // also correct for the XML responses (GetCapabilities, exceptions).
        $body = msIO_getStdoutBufferBytes(); // @phpstan-ignore-line
        msIO_resetHandlers(); // @phpstan-ignore-line

        if ($status === 1) { // MS_FAILURE
            throw RenderException::fromMapScript((string) $body);
        }

        if ($cacheable) {
            $this->tileCache->put($request, $body, $contentType);
        }

        return $this->tileResponse($body, $contentType, $cacheable);
    }

    /**
     * Resolve the loader to use for this request.
     *
     * If the map= query parameter contains a valid absolute path within the
     * configured mapfile_root, a fresh per-request loader is returned for that
     * file. Otherwise the default singleton loader is used.
     */
    private function resolveLoader(Request $request): MapFileLoaderInterface
    {
        $mapParam = trim((string) $request->query('map', ''));
        $rootReal = realpath((string) config('mapserver.paths.mapfile_root', '/mapfiles'));
        $mapReal = realpath($mapParam);

        if (
            $mapParam === ''
            || $rootReal === false
            || $mapReal === false
            || ! str_ends_with($mapParam, '.map')
            || ! is_file($mapReal)
            || ! str_starts_with($mapReal, rtrim($rootReal, '/').'/')
        ) {
            return $this->loader;
        }

        $perRequestLoader = new MapFileLoader;
        $perRequestLoader->load($mapReal);

        return $perRequestLoader;
    }

    private function tileResponse(string $body, string $contentType, bool $cacheable): Response
    {
        $headers = ['Content-Type' => $contentType];

        if ($cacheable) {
            $headers['Cache-Control'] = sprintf(
                '%s, max-age=%d, immutable',
                $this->cacheControlDirective,
                $this->tileCache->ttl(),
            );
        }

        return new Response($body, 200, $headers);
    }
}
