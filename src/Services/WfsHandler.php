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
        $map = (new RequestedMapFile($this->mapfileRoot))->resolve($request, $this->loader)->getMapObj();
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
