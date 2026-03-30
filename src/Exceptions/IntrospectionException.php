<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class IntrospectionException extends MapServerException
{
    public static function fromMapScript(string $error): self
    {
        return new self("Map introspection failed: {$error}");
    }
}
