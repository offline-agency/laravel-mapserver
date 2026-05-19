<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class MapFileInvalidException extends MapServerException
{
    public static function forPath(string $path, string $reason): self
    {
        return new self("Invalid map file '{$path}': {$reason}");
    }
}
