<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * GeoJSON Feature wrapper. The underlying resource is expected to be an
 * associative array shaped like a GeoJSON Feature (type/properties/geometry).
 *
 * @property array{type?: string, id?: int|string, properties?: array<string, mixed>, geometry?: array<string, mixed>|null} $resource
 */
final class FeatureResource extends JsonResource
{
    /**
     * @return array{type: string, id?: int|string, properties: array<string, mixed>, geometry: array<string, mixed>|null}
     */
    public function toArray(Request $request): array
    {
        /** @var array{type?: string, id?: int|string, properties?: array<string, mixed>, geometry?: array<string, mixed>|null} $feature */
        $feature = $this->resource;

        $payload = [
            'type' => $feature['type'] ?? 'Feature',
            'properties' => $feature['properties'] ?? [],
            'geometry' => $feature['geometry'] ?? null,
        ];

        if (isset($feature['id'])) {
            $payload['id'] = $feature['id'];
        }

        return $payload;
    }
}
