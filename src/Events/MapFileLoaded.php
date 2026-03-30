<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class MapFileLoaded
{
    use Dispatchable;

    public function __construct(
        public readonly string $path,
    ) {}
}
