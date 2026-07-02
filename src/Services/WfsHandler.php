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

final class WfsHandler implements OgcHandlerInterface
{
    public function __construct(
        private readonly MapFileLoaderInterface $loader,
        private readonly OgcRequestFactory $requestFactory,
    ) {}

    private function resolveLoader(Request $request): MapFileLoader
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

    public function service(): OgcService
    {
        return OgcService::Wfs;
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
                OgcService::Wfs,
                strtoupper((string) $request->query('REQUEST', '')),
                (microtime(true) - $start) * 1000,
                $successful,
            );
        }
    }

    /**
     * Dispatch an OGC WFS request through MapServer's owsDispatch.
     *
     * Warning: msIO_* functions use global state and are NOT thread-safe.
     * Do not use with Swoole/Octane/FrankenPHP.
     */
    /**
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

    private function dispatch(Request $request): Response
    {
        $map = $this->resolveLoader($request)->getMapObj();
        $owsRequest = $this->requestFactory->fromHttpRequest($request);

        msIO_installStdoutToBuffer(); // @phpstan-ignore-line

        try {
            $status = $map->OWSDispatch($owsRequest); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            msIO_resetHandlers(); // @phpstan-ignore-line

            throw RenderException::fromMapScript($e->getMessage());
        }

        $contentType = msIO_stripStdoutBufferContentType() ?: 'application/xml'; // @phpstan-ignore-line
        $body = msIO_getStdoutBufferString(); // @phpstan-ignore-line
        msIO_resetHandlers(); // @phpstan-ignore-line

        if ($status === 1) { // MS_FAILURE
            throw RenderException::fromMapScript((string) $body);
        }

        return new Response($body, 200, [
            'Content-Type' => $contentType,
        ]);
    }
}
