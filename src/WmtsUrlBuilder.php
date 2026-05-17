<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

/**
 * Fluent builder for WMTS tile URL templates.
 */
final class WmtsUrlBuilder
{
    private string $baseUrl;

    private string $layerName = '';

    private string $style = 'default';

    private string $tileMatrixSet = 'EPSG:3857';

    private function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public static function make(string $baseUrl): self
    {
        return new self($baseUrl);
    }

    public function layer(string $layerName): self
    {
        $clone = clone $this;
        $clone->layerName = $layerName;

        return $clone;
    }

    public function style(string $style): self
    {
        $clone = clone $this;
        $clone->style = $style;

        return $clone;
    }

    public function tileMatrixSet(string $tileMatrixSet): self
    {
        $clone = clone $this;
        $clone->tileMatrixSet = $tileMatrixSet;

        return $clone;
    }

    /**
     * Build a WMTS tile URL template with {z}/{x}/{y} placeholders.
     *
     * @param  bool  $restful  Use RESTful URL structure; false = KVP query string
     */
    public function getTileTemplate(bool $restful = true): string
    {
        if ($restful) {
            return "{$this->baseUrl}/{$this->layerName}/{$this->style}/{$this->tileMatrixSet}/{z}/{x}/{y}.png";
        }

        $params = [
            'SERVICE' => 'WMTS',
            'VERSION' => '1.0.0',
            'REQUEST' => 'GetTile',
            'LAYER' => $this->layerName,
            'STYLE' => $this->style,
            'TILEMATRIXSET' => $this->tileMatrixSet,
            'TILEMATRIX' => '{z}',
            'TILEROW' => '{y}',
            'TILECOL' => '{x}',
            'FORMAT' => 'image/png',
        ];

        return $this->baseUrl.'?'.http_build_query($params);
    }
}
