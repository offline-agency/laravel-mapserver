<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;

/**
 * @property LayerInfo $resource
 */
final class LayerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var LayerInfo $layer */
        $layer = $this->resource;

        return $layer->toArray();
    }
}
