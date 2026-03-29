<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class MapFileNotFoundException extends MapServerException
{
    public static function forPath(string $path): self
    {
        return new self("Map file not found at: {$path}");
    }
}
