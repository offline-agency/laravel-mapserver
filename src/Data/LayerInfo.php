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
        public ?int $opacity = null,
        public ?float $minScaleDenom = null,
        public ?float $maxScaleDenom = null,
        public int $numClasses = 0,
        /** @var array<string, string> */
        public array $metadata = [],
    ) {}

    /**
     * @return array{name: string, type: string, status: string, index: int, connectionType: ?string, connection: ?string, data: ?string, extent: ?array{float, float, float, float}, projection: ?string, opacity: ?int, minScaleDenom: ?float, maxScaleDenom: ?float, numClasses: int, metadata: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'status' => $this->status->value,
            'index' => $this->index,
            'connectionType' => $this->connectionType?->value,
            'connection' => $this->connection,
            'data' => $this->data,
            'extent' => $this->extent?->toArray(),
            'projection' => $this->projection?->definition,
            'opacity' => $this->opacity,
            'minScaleDenom' => $this->minScaleDenom,
            'maxScaleDenom' => $this->maxScaleDenom,
            'numClasses' => $this->numClasses,
            'metadata' => $this->metadata,
        ];
    }
}
