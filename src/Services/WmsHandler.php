<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

final class WmsHandler implements OgcHandlerInterface
{
    public function __construct(
        private readonly MapFileLoaderInterface $loader,
        private readonly OgcRequestFactory $requestFactory,
        private readonly WmsGetMapTileCache $tileCache,
        private readonly string $cacheControlDirective = 'public',
        private readonly string $mapfileRoot = '/mapfiles',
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
        // A per-request map= is part of the cache key; it is only parsed on a miss.
        $requestedPath = (new RequestedMapFile($this->mapfileRoot))->path($request);
        $cacheable = $this->tileCache->isCacheable($request);

        if ($cacheable) {
            $cached = $this->tileCache->get($request, $requestedPath);

            if ($cached !== null) {
                return $this->tileResponse($cached['body'], $cached['contentType'], $cacheable);
            }
        }

        $loader = $requestedPath === null ? $this->loader : (new MapFileLoader)->load($requestedPath);
        $map = RequestedMapFile::mapObj($loader);
        ['body' => $body, 'contentType' => $contentType] = OwsDispatcher::dispatch(
            $map,
            $this->requestFactory->fromHttpRequest($request),
        );

        if ($cacheable) {
            $this->tileCache->put($request, $body, $contentType, $requestedPath);
        }

        return $this->tileResponse($body, $contentType, $cacheable);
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
