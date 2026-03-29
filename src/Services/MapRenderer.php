<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;

final class MapRenderer implements MapRendererInterface
{
    private ?int $width = null;

    private ?int $height = null;

    private ?BoundingBox $extent = null;

    private ?OutputFormatType $format = null;

    private ?Projection $projection = null;

    public function __construct(
        private readonly MapFileLoader $loader,
    ) {}

    public function render(?BoundingBox $extent = null, ?int $width = null, ?int $height = null): MapImage
    {
        $map = $this->loader->getMapObj();

        $activeWidth = $width ?? $this->width ?? (int) $map->width; // @phpstan-ignore-line
        $activeHeight = $height ?? $this->height ?? (int) $map->height; // @phpstan-ignore-line
        $map->set('width', $activeWidth); // @phpstan-ignore-line
        $map->set('height', $activeHeight); // @phpstan-ignore-line

        $activeExtent = $extent ?? $this->extent;
        if ($activeExtent !== null) {
            $map->setExtent( // @phpstan-ignore-line
                $activeExtent->minX,
                $activeExtent->minY,
                $activeExtent->maxX,
                $activeExtent->maxY,
            );
        }

        if ($this->projection !== null) {
            $map->setProjection($this->projection->toMapScriptString()); // @phpstan-ignore-line
        }

        $activeFormat = $this->format;
        if ($activeFormat !== null) {
            $map->selectOutputFormat($activeFormat->value); // @phpstan-ignore-line
        }

        return $this->drawMap($map, $activeWidth, $activeHeight, $activeFormat);
    }

    public function renderLayer(string $layerName, ?BoundingBox $extent = null): MapImage
    {
        $map = $this->loader->getMapObj();
        $mapFilePath = $this->loader->getMapFilePath() ?? '[unknown]';

        $targetLayer = $map->getLayerByName($layerName); // @phpstan-ignore-line
        if ($targetLayer === null || $targetLayer === false) {
            throw LayerNotFoundException::forName($layerName, $mapFilePath);
        }

        $layerStatuses = [];
        $numLayers = (int) $map->numlayers; // @phpstan-ignore-line
        for ($i = 0; $i < $numLayers; $i++) {
            $layer = $map->getLayer($i); // @phpstan-ignore-line
            $layerStatuses[$i] = (int) $layer->status; // @phpstan-ignore-line
            $layer->set('status', 0); // @phpstan-ignore-line
        }

        $targetLayer->set('status', 1); // @phpstan-ignore-line

        try {
            $result = $this->render($extent);
        } finally {
            for ($i = 0; $i < $numLayers; $i++) {
                $map->getLayer($i)->set('status', $layerStatuses[$i]); // @phpstan-ignore-line
            }
        }

        return $result;
    }

    public function legend(): MapImage
    {
        $map = $this->loader->getMapObj();

        try {
            $imageObj = $map->drawLegend(); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        }

        if ($imageObj === null || $imageObj === false) {
            throw RenderException::fromMapScript('drawLegend() returned null');
        }

        return $this->imageObjToMapImage($imageObj, $map);
    }

    public function scalebar(): MapImage
    {
        $map = $this->loader->getMapObj();

        try {
            $imageObj = $map->drawScalebar(); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        }

        if ($imageObj === null || $imageObj === false) {
            throw RenderException::fromMapScript('drawScalebar() returned null');
        }

        return $this->imageObjToMapImage($imageObj, $map);
    }

    public function referenceMap(): MapImage
    {
        $map = $this->loader->getMapObj();

        try {
            $imageObj = $map->drawReferenceMap(); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        }

        if ($imageObj === null || $imageObj === false) {
            throw RenderException::fromMapScript('drawReferenceMap() returned null');
        }

        return $this->imageObjToMapImage($imageObj, $map);
    }

    public function getExtent(): BoundingBox
    {
        $map = $this->loader->getMapObj();
        $extent = $map->extent; // @phpstan-ignore-line

        return BoundingBox::fromMapScript($extent);
    }

    public function setExtent(BoundingBox $extent): self
    {
        $this->extent = $extent;

        return $this;
    }

    public function setSize(int $width, int $height): self
    {
        $this->width = $width;
        $this->height = $height;

        return $this;
    }

    public function setProjection(Projection $projection): self
    {
        $this->projection = $projection;

        return $this;
    }

    public function setOutputFormat(OutputFormatType $format): self
    {
        $this->format = $format;

        return $this;
    }

    /**
     * @param  \mapObj  $map
     */
    private function drawMap(object $map, int $width, int $height, ?OutputFormatType $format): MapImage
    {
        try {
            $imageObj = $map->draw(); // @phpstan-ignore-line
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        }

        if ($imageObj === null || $imageObj === false) {
            throw RenderException::fromMapScript('draw() returned null');
        }

        return $this->imageObjToMapImage($imageObj, $map, $width, $height, $format);
    }

    /**
     * @param  \imageObj  $imageObj
     * @param  \mapObj  $map
     */
    private function imageObjToMapImage(
        object $imageObj,
        object $map,
        ?int $width = null,
        ?int $height = null,
        ?OutputFormatType $format = null,
    ): MapImage {
        $bytes = $imageObj->saveImage(''); // @phpstan-ignore-line
        $outputFormat = $map->outputformat; // @phpstan-ignore-line
        $mimeType = (string) ($outputFormat->mimetype ?? 'image/png'); // @phpstan-ignore-line

        $resolvedFormat = $format ?? $this->resolveFormat((string) ($outputFormat->name ?? 'png')); // @phpstan-ignore-line

        return new MapImage(
            bytes: (string) $bytes,
            format: $resolvedFormat,
            width: $width ?? (int) $map->width, // @phpstan-ignore-line
            height: $height ?? (int) $map->height, // @phpstan-ignore-line
            mimeType: $mimeType,
        );
    }

    private function resolveFormat(string $name): OutputFormatType
    {
        $name = strtolower($name);

        return match (true) {
            str_contains($name, 'png8') => OutputFormatType::PNG8,
            str_contains($name, 'png') => OutputFormatType::PNG,
            str_contains($name, 'jpeg'), str_contains($name, 'jpg') => OutputFormatType::JPEG,
            str_contains($name, 'gif') => OutputFormatType::GIF,
            str_contains($name, 'svg') => OutputFormatType::SVG,
            str_contains($name, 'pdf') => OutputFormatType::PDF,
            str_contains($name, 'mvt') => OutputFormatType::MVT,
            default => OutputFormatType::PNG,
        };
    }
}
