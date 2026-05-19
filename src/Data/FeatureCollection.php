<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Data;

use Illuminate\Http\JsonResponse;

final readonly class FeatureCollection
{
    /**
     * @param  list<array<string, mixed>>  $features
     */
    public function __construct(
        public array $features,
        public ?BoundingBox $extent = null,
        public ?Projection $projection = null,
        public int $totalCount = 0,
    ) {}

    /**
     * @return array{type: string, features: list<array<string, mixed>>, bbox?: list<float>, crs?: array{type: string, properties: array{name: string}}, totalFeatures: int}
     */
    #[\NoDiscard]
    public function toGeoJson(): array
    {
        $payload = [
            'type' => 'FeatureCollection',
            'features' => $this->features,
            'totalFeatures' => $this->totalCount,
        ];

        if ($this->extent !== null) {
            $payload['bbox'] = [
                $this->extent->minX,
                $this->extent->minY,
                $this->extent->maxX,
                $this->extent->maxY,
            ];
        }

        if ($this->projection !== null) {
            $payload['crs'] = [
                'type' => 'name',
                'properties' => ['name' => $this->projection->definition],
            ];
        }

        return $payload;
    }

    #[\NoDiscard]
    public function toResponse(): JsonResponse
    {
        return new JsonResponse($this->toGeoJson());
    }
}
