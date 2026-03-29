<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class InvalidProjectionException extends MapServerException
{
    public static function forDefinition(string $definition): self
    {
        return new self("Invalid projection definition: {$definition}");
    }
}
