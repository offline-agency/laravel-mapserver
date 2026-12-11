<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\OgcHandlerInterface;
use OfflineAgency\LaravelMapserver\Enums\OgcService;
use OfflineAgency\LaravelMapserver\Events\OgcRequestHandled;

final class WfsHandler implements OgcHandlerInterface
{
    public function __construct(
        private readonly MapFileLoaderInterface $loader,
        private readonly OgcRequestFactory $requestFactory,
        private readonly string $mapfileRoot = '/mapfiles',
    ) {}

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
    private function dispatch(Request $request): Response
    {
        $map = RequestedMapFile::mapObj((new RequestedMapFile($this->mapfileRoot))->resolve($request, $this->loader));
        ['body' => $body, 'contentType' => $contentType] = OwsDispatcher::dispatch(
            $map,
            $this->requestFactory->fromHttpRequest($request),
        );

        return new Response($body, 200, [
            'Content-Type' => $contentType,
        ]);
    }
}
