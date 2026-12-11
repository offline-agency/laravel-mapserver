<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

/**
 * Indexed access to MapScript child objects.
 *
 * The SWIG getters return NULL for an index outside [0, count): callers loop
 * over the counts MapServer reports, so NULL means the map changed under
 * them, which is reported instead of failing later on a null object.
 *
 * @internal Shared by the services of this package.
 */
final class MapObjects
{
    public static function layer(\mapObj $map, int $index): \layerObj
    {
        return $map->getLayer($index)
            ?? throw new \OutOfRangeException("MapScript has no layer at index {$index}.");
    }

    public static function outputFormat(\mapObj $map, int $index): \outputFormatObj
    {
        return $map->getOutputFormat($index)
            ?? throw new \OutOfRangeException("MapScript has no output format at index {$index}.");
    }

    public static function layerClass(\layerObj $layer, int $index): \classObj
    {
        return $layer->getClass($index)
            ?? throw new \OutOfRangeException("MapScript has no class at index {$index}.");
    }
}
