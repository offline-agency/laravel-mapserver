<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Support\Facades\Cache;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\MapImage;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Events\MapRendered;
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
        private readonly bool $cacheEnabled = false,
        private readonly int $cacheTtl = 3600,
    ) {}

    public function render(?BoundingBox $extent = null, ?int $width = null, ?int $height = null): MapImage
    {
        $map = $this->loader->getMapObj();

        $activeWidth = $width ?? $this->width ?? (int) $map->width; // @phpstan-ignore-line
        $activeHeight = $height ?? $this->height ?? (int) $map->height; // @phpstan-ignore-line

        $activeExtent = $extent ?? $this->extent;
        $activeFormat = $this->format;

        if ($this->cacheEnabled) {
            $cacheKey = $this->buildCacheKey('render', $activeWidth, $activeHeight, $activeExtent, $activeFormat);

            return Cache::remember($cacheKey, $this->cacheTtl, function () use ($map, $activeWidth, $activeHeight, $activeExtent, $activeFormat): MapImage {
                return $this->executeRender($map, $activeWidth, $activeHeight, $activeExtent, $activeFormat);
            });
        }

        return $this->executeRender($map, $activeWidth, $activeHeight, $activeExtent, $activeFormat);
    }

    /**
     * @param  \mapObj  $map
     */
    private function executeRender(object $map, int $width, int $height, ?BoundingBox $extent, ?OutputFormatType $format): MapImage
    {
        $map->width = $width; // @phpstan-ignore-line
        $map->height = $height; // @phpstan-ignore-line

        if ($extent !== null) {
            $map->setExtent($extent->minX, $extent->minY, $extent->maxX, $extent->maxY); // @phpstan-ignore-line
        }

        if ($this->projection !== null) {
            $map->setProjection($this->projection->toMapScriptString()); // @phpstan-ignore-line
        }

        if ($format !== null) {
            $map->selectOutputFormat($format->value); // @phpstan-ignore-line
        }

        $start = microtime(true);
        $image = $this->drawMap($map, $width, $height, $format);
        $durationMs = (microtime(true) - $start) * 1000;

        MapRendered::dispatch($width, $height, $extent, $format, $durationMs);

        return $image;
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
            $layer->status = 0; // @phpstan-ignore-line
        }

        $targetLayer->status = 1; // @phpstan-ignore-line

        try {
            $result = $this->render($extent);
        } finally {
            for ($i = 0; $i < $numLayers; $i++) {
                $map->getLayer($i)->status = $layerStatuses[$i]; // @phpstan-ignore-line
            }
        }

        return $result;
    }

    public function legend(): MapImage
    {
        if ($this->cacheEnabled) {
            $cacheKey = $this->buildCacheKey('legend');

            return Cache::remember($cacheKey, $this->cacheTtl, fn (): MapImage => $this->executeLegend());
        }

        return $this->executeLegend();
    }

    public function scalebar(): MapImage
    {
        if ($this->cacheEnabled) {
            $cacheKey = $this->buildCacheKey('scalebar');

            return Cache::remember($cacheKey, $this->cacheTtl, fn (): MapImage => $this->executeScalebar());
        }

        return $this->executeScalebar();
    }

    public function referenceMap(): MapImage
    {
        if ($this->cacheEnabled) {
            $cacheKey = $this->buildCacheKey('referenceMap');

            return Cache::remember($cacheKey, $this->cacheTtl, fn (): MapImage => $this->executeReferenceMap());
        }

        return $this->executeReferenceMap();
    }

    private function executeLegend(): MapImage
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

    private function executeScalebar(): MapImage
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

    private function executeReferenceMap(): MapImage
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
        $bytes = $imageObj->getBytes(); // @phpstan-ignore-line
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

    private function buildCacheKey(string $operation, ?int $width = null, ?int $height = null, ?BoundingBox $extent = null, ?OutputFormatType $format = null): string
    {
        $map = $this->loader->getMapObj();
        $parts = [
            'mapserver',
            $operation,
            $this->loader->getMapFilePath() ?? 'unknown',
            "w:{$width}",
            "h:{$height}",
            'ext:'.($extent !== null ? implode(',', $extent->toArray()) : 'default'),
            'fmt:'.($format !== null ? $format->value : 'default'),
            'proj:'.($this->projection !== null ? $this->projection->definition : 'default'),
        ];

        $numLayers = (int) $map->numlayers; // @phpstan-ignore-line
        $layerStates = [];
        for ($i = 0; $i < $numLayers; $i++) {
            $layer = $map->getLayer($i); // @phpstan-ignore-line
            $layerStates[] = (string) $layer->name.':'.$layer->status; // @phpstan-ignore-line
        }
        $parts[] = 'layers:'.implode(';', $layerStates);

        return md5(implode('|', $parts));
    }
}
