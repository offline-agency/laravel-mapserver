<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class LayerNotFoundException extends MapServerException
{
    public static function forName(string $name, string $mapFile): self
    {
        return new self("Layer '{$name}' not found in map file '{$mapFile}'");
    }
}
