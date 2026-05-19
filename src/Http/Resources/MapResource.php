<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OfflineAgency\LaravelMapserver\Data\MapInfo;

/**
 * @property MapInfo $resource
 */
final class MapResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var MapInfo $info */
        $info = $this->resource;

        return $info->toArray();
    }
}
