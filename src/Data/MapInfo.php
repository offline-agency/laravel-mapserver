<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use OfflineAgency\LaravelMapserver\Enums\MapUnit;

final readonly class MapInfo
{
    public function __construct(
        public string $name,
        public int $width,
        public int $height,
        public BoundingBox $extent,
        public ?Projection $projection,
        public MapUnit $units,
        public string $imageType,
        public int $layerCount,
    ) {}

    /**
     * @return array{name: string, width: int, height: int, extent: array{float, float, float, float}, projection: ?string, units: string, imageType: string, layerCount: int}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'width' => $this->width,
            'height' => $this->height,
            'extent' => $this->extent->toArray(),
            'projection' => $this->projection?->definition,
            'units' => $this->units->value,
            'imageType' => $this->imageType,
            'layerCount' => $this->layerCount,
        ];
    }
}
