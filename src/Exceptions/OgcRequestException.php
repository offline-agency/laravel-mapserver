<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class OgcRequestException extends MapServerException
{
    public static function invalidParameter(string $param, string $reason): self
    {
        return new self("Invalid OGC parameter '{$param}': {$reason}");
    }

    public static function unsupportedService(string $service): self
    {
        return new self("Unsupported OGC service: '{$service}'");
    }
}
