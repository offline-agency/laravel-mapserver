<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Contracts;

use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;

interface MapRendererInterface
{
    public function render(?BoundingBox $extent = null, ?int $width = null, ?int $height = null): MapImage;

    public function renderLayer(string $layerName, ?BoundingBox $extent = null): MapImage;

    public function legend(): MapImage;

    public function scalebar(): MapImage;

    public function referenceMap(): MapImage;

    public function getExtent(): BoundingBox;

    public function setExtent(BoundingBox $extent): self;

    public function setSize(int $width, int $height): self;

    public function setProjection(Projection $projection): self;

    public function setOutputFormat(OutputFormatType $format): self;
}
