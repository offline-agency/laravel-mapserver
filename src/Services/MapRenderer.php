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

        $activeWidth = $width ?? $this->width ?? (int) $map->width;
        $activeHeight = $height ?? $this->height ?? (int) $map->height;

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
        $map->width = $width;
        $map->height = $height;

        if ($extent !== null) {
            $map->setExtent($extent->minX, $extent->minY, $extent->maxX, $extent->maxY);
        }

        if ($this->projection !== null) {
            $map->setProjection($this->projection->toMapScriptString());
        }

        if ($format !== null) {
            $map->selectOutputFormat($format->value);
        }

        $start = microtime(true);
        $image = $this->capture($map, fn (): ?\imageObj => $map->draw(), 'draw', $format);
        $durationMs = (microtime(true) - $start) * 1000;

        MapRendered::dispatch($width, $height, $extent, $format, $durationMs);

        return $image;
    }

    public function renderLayer(string $layerName, ?BoundingBox $extent = null): MapImage
    {
        $map = $this->loader->getMapObj();
        $mapFilePath = $this->loader->getMapFilePath() ?? '[unknown]';

        $targetLayer = $map->getLayerByName($layerName);
        if ($targetLayer === null || $targetLayer === false) {
            throw LayerNotFoundException::forName($layerName, $mapFilePath);
        }

        $layerStatuses = [];
        $numLayers = (int) $map->numlayers;
        for ($i = 0; $i < $numLayers; $i++) {
            $layer = MapObjects::layer($map, $i);
            $layerStatuses[$i] = (int) $layer->status;
            $layer->status = 0;
        }

        $targetLayer->status = 1;

        try {
            $result = $this->render($extent);
        } finally {
            for ($i = 0; $i < $numLayers; $i++) {
                MapObjects::layer($map, $i)->status = $layerStatuses[$i];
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

        return $this->capture($map, fn (): ?\imageObj => $map->drawLegend(), 'drawLegend');
    }

    private function executeScalebar(): MapImage
    {
        $map = $this->loader->getMapObj();

        return $this->capture($map, fn (): ?\imageObj => $map->drawScalebar(), 'drawScalebar');
    }

    private function executeReferenceMap(): MapImage
    {
        $map = $this->loader->getMapObj();

        return $this->capture($map, fn (): ?\imageObj => $map->drawReferenceMap(), 'drawReferenceMap');
    }

    public function getExtent(): BoundingBox
    {
        $map = $this->loader->getMapObj();
        $extent = $map->extent;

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
     * Runs a MapScript draw call and reads the image it produced.
     *
     * The binding raises MapServer errors as exceptions; the declared NULL
     * return is turned into one too. Every failure becomes a RenderException.
     *
     * @param  \Closure(): ?\imageObj  $draw
     */
    private function capture(\mapObj $map, \Closure $draw, string $operation, ?OutputFormatType $format = null): MapImage
    {
        try {
            $image = $draw() ?? throw new \RuntimeException("{$operation}() returned no image");
            $bytes = $image->getBytes();
        } catch (\Throwable $e) {
            throw RenderException::fromMapScript($e->getMessage());
        }

        $outputFormat = $map->outputformat;

        return new MapImage(
            bytes: $bytes,
            format: $format ?? $this->resolveFormat((string) $outputFormat->name),
            width: $image->width,
            height: $image->height,
            mimeType: (string) ($outputFormat->mimetype ?? 'image/png'),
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

        $numLayers = (int) $map->numlayers;
        $layerStates = [];
        for ($i = 0; $i < $numLayers; $i++) {
            $layer = MapObjects::layer($map, $i);
            $layerStates[] = (string) $layer->name.':'.$layer->status;
        }
        $parts[] = 'layers:'.implode(';', $layerStates);

        return md5(implode('|', $parts));
    }
}
