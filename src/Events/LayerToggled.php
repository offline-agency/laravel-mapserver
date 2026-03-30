<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Events;

use Illuminate\Foundation\Events\Dispatchable;

final class LayerToggled
{
    use Dispatchable;

    /**
     * @param  array<int, string>  $layers
     */
    public function __construct(
        public readonly array $layers,
        public readonly string $action,
    ) {}
}
