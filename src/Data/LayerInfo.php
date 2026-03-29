<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;

final readonly class LayerInfo
{
    public function __construct(
        public string $name,
        public LayerType $type,
        public Status $status,
        public int $index,
        public ?ConnectionType $connectionType = null,
        public ?string $connection = null,
        public ?string $data = null,
        public ?BoundingBox $extent = null,
        public ?Projection $projection = null,
    ) {}
}
