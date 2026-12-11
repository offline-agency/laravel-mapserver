<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use OfflineAgency\LaravelMapserver\Exceptions\RenderException;

/**
 * Runs an OGC request through MapServer's OWSDispatch and captures the
 * response MapServer writes to its stdout buffer.
 *
 * Warning: msIO_* functions use global state and are NOT thread-safe. They are
 * called by the lowercase names the extension registers (Pint's
 * native_function_casing enforces them when the extension is loaded).
 * Do not use with Swoole/Octane/FrankenPHP.
 *
 * @internal Shared by the WMS and WFS handlers.
 */
final class OwsDispatcher
{
    /**
     * @return array{body: string, contentType: string}
     *
     * @throws RenderException when MapServer raises an error or reports MS_FAILURE
     */
    public static function dispatch(\mapObj $map, \OWSRequest $request): array
    {
        msio_installstdouttobuffer();

        try {
            $status = $map->OWSDispatch($request);
            $contentType = msio_stripstdoutbuffercontenttype() ?: 'application/xml';
            // Binary-safe: WMS GetMap returns images, which getStdoutBufferString()
            // would truncate at the first NUL byte. Also correct for XML/GML.
            $body = msio_getstdoutbufferbytes();
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        } finally {
            msio_resethandlers();
        }

        // MS_FAILURE without a raised error: MapServer wrote an OGC exception
        // report (WFS does this) instead of a response.
        if ($status === MS_FAILURE) {
            throw RenderException::fromMapScript($body);
        }

        return ['body' => $body, 'contentType' => $contentType];
    }
}
