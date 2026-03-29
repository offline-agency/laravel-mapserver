<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Exceptions;

final class ExtensionNotLoadedException extends MapServerException
{
    public static function create(): self
    {
        return new self(
            'The php_mapscript extension is not loaded. Install MapServer 8.4+ and enable the mapscript PHP module.'
        );
    }
}
