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
        $cacheable = $this->tileCache->isCacheable($request);

        if ($cacheable) {
            $cached = $this->tileCache->get($request);

            if ($cached !== null) {
                return $this->tileResponse($cached['body'], $cached['contentType'], $cacheable);
            }
        }

        $loader = (new RequestedMapFile($this->mapfileRoot))->resolve($request, $this->loader);
        $map = $loader->getMapObj();
        $owsRequest = $this->requestFactory->fromHttpRequest($request);

        msIO_installStdoutToBuffer(); // @phpstan-ignore-line

        try {
            $status = $map->OWSDispatch($owsRequest); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            msIO_resetHandlers(); // @phpstan-ignore-line

            throw RenderException::fromMapScript($e->getMessage());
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
