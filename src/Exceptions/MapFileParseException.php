<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class MapFileParseException extends MapServerException
{
    public static function forFile(string $path, string $error): self
    {
        return new self("Failed to parse map file '{$path}': {$error}");
    }
}
