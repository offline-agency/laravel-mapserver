<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Events;

use Illuminate\Foundation\Events\Dispatchable;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

final class MapRendered
{
    use Dispatchable;

    public function __construct(
        public readonly int $width,
        public readonly int $height,
        public readonly ?BoundingBox $extent,
        public readonly ?OutputFormatType $format,
        public readonly float $durationMs,
    ) {}
}
