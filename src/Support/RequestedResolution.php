<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Support;

use Illuminate\Http\Request;

/**
 * The `MAP_RESOLUTION` a WMS GetMap asks for (the print DPI a client wants labels and symbols drawn at).
 *
 * MapServer's own WMS dispatch ignores it, so the handler applies it to the map object. It is the ONE vendor
 * parameter honoured this way: it is numeric, bounded, and anything else is ignored (the mapfile's own
 * RESOLUTION stays), so a client cannot make MapServer draw at an absurd size.
 */
final class RequestedResolution
{
    public const PARAMETER = 'MAP_RESOLUTION';

    public const MIN = 36.0;

    public const MAX = 1200.0;

    public static function fromRequest(Request $request): ?float
    {
        $value = $request->query(self::PARAMETER);

        if (! is_string($value) || ! is_numeric($value)) {
            return null;
        }

        $resolution = (float) $value;

        return is_finite($resolution) && $resolution >= self::MIN && $resolution <= self::MAX ? $resolution : null;
    }
}
