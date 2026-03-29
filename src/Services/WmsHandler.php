<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;

final class WmsHandler
{
    public function __construct(
        private readonly MapFileLoader $loader,
        private readonly OgcRequestFactory $requestFactory,
    ) {}

    public function handleRequest(Request $request): Response
    {
        return $this->dispatch($request);
    }

    /**
     * Dispatch an OGC WMS request through MapServer's owsDispatch.
     *
     * Warning: msIO_* functions use global state and are NOT thread-safe.
     * Do not use with Swoole/Octane/FrankenPHP.
     */
    private function dispatch(Request $request): Response
    {
        $map = $this->loader->getMapObj();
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
