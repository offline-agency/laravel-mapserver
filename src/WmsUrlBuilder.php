<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

use OfflineAgency\LaravelMapserver\Enums\WmsImageFormat;
use OfflineAgency\LaravelMapserver\Enums\WmsVersion;

/**
 * Fluent builder for WMS request URLs (GetMap, GetLegendGraphic).
 */
final class WmsUrlBuilder
{
    private string $baseUrl;

    private WmsVersion $version = WmsVersion::V130;

    private WmsImageFormat $format = WmsImageFormat::Png;

    /** @var list<string> */
    private array $layers = [];

    /** @var list<string> */
    private array $styles = [];

    private int $srid = 4326;

    private bool $transparent = true;

    private ?string $cqlFilter = null;

    private ?string $sld = null;

    private ?int $gutter = null;

    private ?int $buffer = null;

    private ?int $width = null;

    private ?int $height = null;

    private function __construct(string $baseUrl)
    {
        $this->baseUrl = $baseUrl;
    }

    public static function make(string $baseUrl): self
    {
        return new self($baseUrl);
    }

    public function srid(int $srid): self
    {
        $clone = clone $this;
        $clone->srid = $srid;

        return $clone;
    }

    /** @param list<string> $layers */
    public function layers(array $layers): self
    {
        $clone = clone $this;
        $clone->layers = $layers;

        return $clone;
    }

    /** @param list<string> $styles */
    public function styles(array $styles): self
    {
        $clone = clone $this;
        $clone->styles = $styles;

        return $clone;
    }

    public function transparent(bool $transparent): self
    {
        $clone = clone $this;
        $clone->transparent = $transparent;

        return $clone;
    }

    public function versionFromLegacyId(int $id): self
    {
        $clone = clone $this;
        $clone->version = WmsVersion::fromLegacyId($id);

        return $clone;
    }

    public function formatFromLegacyId(int $id): self
    {
        $clone = clone $this;
        $clone->format = WmsImageFormat::fromLegacyId($id);

        return $clone;
    }

    public function filter(string $cqlFilter): self
    {
        $clone = clone $this;
        $clone->cqlFilter = $cqlFilter;

        return $clone;
    }

    public function sld(string $sld): self
    {
        $clone = clone $this;
        $clone->sld = $sld;

        return $clone;
    }

    public function gutter(int $gutter): self
    {
        $clone = clone $this;
        $clone->gutter = $gutter;

        return $clone;
    }

    public function buffer(int $buffer): self
    {
        $clone = clone $this;
        $clone->buffer = $buffer;

        return $clone;
    }

    public function size(int $width, int $height): self
    {
        $clone = clone $this;
        $clone->width = $width;
        $clone->height = $height;

        return $clone;
    }

    /**
     * Build a WMS GetMap URL template with {bbox-epsg-XXXX} placeholder.
     */
    public function getMap(): string
    {
        $crsParam = $this->version === WmsVersion::V130 ? 'CRS' : 'SRS';
        $bboxParam = "bbox-epsg-{$this->srid}";

        $params = [
            'SERVICE' => 'WMS',
            'VERSION' => $this->version->value,
            'REQUEST' => 'GetMap',
            $crsParam => "EPSG:{$this->srid}",
            'LAYERS' => implode(',', $this->layers),
            'FORMAT' => $this->format->value,
            'TRANSPARENT' => $this->transparent ? 'TRUE' : 'FALSE',
            'BBOX' => "{{$bboxParam}}",
            'WIDTH' => $this->width ?? 512,
            'HEIGHT' => $this->height ?? 512,
        ];

        if ($this->cqlFilter !== null) {
            $params['CQL_FILTER'] = $this->cqlFilter;
        }

        if ($this->styles !== []) {
            $params['STYLES'] = implode(',', $this->styles);
        }

        if ($this->sld !== null) {
            $params['SLD_BODY'] = $this->sld;
        }

        if ($this->gutter !== null) {
            $params['MAP_GUTTER'] = $this->gutter;
        }

        if ($this->buffer !== null) {
            $params['BUFFER'] = $this->buffer;
        }

        return $this->appendQuery($params);
    }

    /**
     * Build a WMS GetLegendGraphic URL for the given layer name.
     */
    public function getLegendGraphic(string $layerName): string
    {
        $params = [
            'SERVICE' => 'WMS',
            'VERSION' => $this->version->value,
            'REQUEST' => 'GetLegendGraphic',
            'LAYER' => $layerName,
            'FORMAT' => $this->format->value,
        ];

        return $this->appendQuery($params);
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function appendQuery(array $params): string
    {
        // baseUrl may already carry a query string (e.g. an auth token appended by the
        // caller), so the separator can't be hard-coded to '?' — that would produce an
        // invalid double-'?' URL and silently corrupt both query strings.
        $separator = str_contains($this->baseUrl, '?') ? '&' : '?';

        return $this->baseUrl.$separator.http_build_query($params);
    }
}
