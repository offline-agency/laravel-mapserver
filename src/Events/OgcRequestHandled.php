<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Events;

use Illuminate\Foundation\Events\Dispatchable;
use OfflineAgency\LaravelMapserver\Enums\OgcService;

final class OgcRequestHandled
{
    use Dispatchable;

    public function __construct(
        public readonly OgcService $service,
        public readonly string $request,
        public readonly float $durationMs,
        public readonly bool $successful = true,
    ) {}
}
