<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class RenderException extends MapServerException
{
    public static function fromMapScript(string $error): self
    {
        return new self("Map rendering failed: {$error}");
    }
}
