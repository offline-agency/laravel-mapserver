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
        // Trailing slashes are trimmed from the path only (getTileTemplate()):
        // a query string such as a token may legitimately end with '/'.
        $this->baseUrl = $baseUrl;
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
        // The base URL may carry a query string (e.g. a masked access token):
        // keep it after the path, and append KVP parameters with '&'.
        $queryStart = strpos($this->baseUrl, '?');
        $path = rtrim($queryStart === false ? $this->baseUrl : substr($this->baseUrl, 0, $queryStart), '/');
        $query = $queryStart === false ? null : substr($this->baseUrl, $queryStart + 1);

        if ($restful) {
            $url = "{$path}/{$this->layerName}/{$this->style}/{$this->tileMatrixSet}/{z}/{x}/{y}.png";

            return $query === null ? $url : "{$url}?{$query}";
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

        // Tile clients substitute the literal {z}/{x}/{y}: keep them unencoded.
        $kvp = strtr(http_build_query($params), ['%7Bz%7D' => '{z}', '%7Bx%7D' => '{x}', '%7By%7D' => '{y}']);

        return $query === null ? "{$path}?{$kvp}" : "{$path}?{$query}&{$kvp}";
    }
}
