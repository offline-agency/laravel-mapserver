<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;

/**
 * Laravel cache for WMS GetMap square tiles (e.g. 512×512).
 *
 * @phpstan-type CachedTile array{body: string, contentType: string}
 */
final readonly class WmsGetMapTileCache
{
    private const string KEY_PREFIX = 'mapserver:wms-tile:';

    /** @var list<string> */
    private const array BUST_PARAMS = ['_ts', 'TIME', 'nocache'];

    /**
     * @param  list<int>  $tileSizes
     */
    public function __construct(
        private MapFileLoaderInterface $loader,
        private bool $enabled,
        private int $ttl,
        private array $tileSizes = [512],
    ) {}

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function ttl(): int
    {
        return $this->ttl;
    }

    public function isCacheable(Request $request): bool
    {
        if (! $this->enabled) {
            return false;
        }

        if (strtoupper((string) $request->query('REQUEST', '')) !== 'GETMAP') {
            return false;
        }

        $width = $this->parseDimension($request->query('WIDTH'));
        $height = $this->parseDimension($request->query('HEIGHT'));

        if ($width === null || $height === null || $width !== $height) {
            return false;
        }

        return in_array($width, $this->tileSizes, true);
    }

    public function shouldBypassCache(Request $request): bool
    {
        foreach (self::BUST_PARAMS as $param) {
            if ($request->query->has($param)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return CachedTile|null
     */
    public function get(Request $request, ?MapFileLoaderInterface $mapFile = null): ?array
    {
        if (! $this->isCacheable($request) || $this->shouldBypassCache($request)) {
            return null;
        }

        /** @var CachedTile|null $cached */
        $cached = Cache::get($this->buildKey($request, $mapFile));

        return $cached;
    }

    public function put(Request $request, string $body, string $contentType, ?MapFileLoaderInterface $mapFile = null): void
    {
        if (! $this->isCacheable($request)) {
            return;
        }

        Cache::put($this->buildKey($request, $mapFile), [
            'body' => $body,
            'contentType' => $contentType,
        ], $this->ttl);
    }

    /**
     * @param  MapFileLoaderInterface|null  $mapFile  the mapfile that serves the request
     *                                                (a per-request ?map=), default: the configured one
     */
    public function buildKey(Request $request, ?MapFileLoaderInterface $mapFile = null): string
    {
        $bbox = $this->normalizeBbox((string) $request->query('BBOX', ''));
        $srs = (string) ($request->query('SRS') ?? $request->query('CRS') ?? '');

        $parts = [
            ($mapFile ?? $this->loader)->getMapFilePath() ?? 'unknown',
            'LAYERS:'.(string) $request->query('LAYERS', ''),
            'SRS:'.$srs,
            'BBOX:'.$bbox,
            'WIDTH:'.(string) $request->query('WIDTH', ''),
            'HEIGHT:'.(string) $request->query('HEIGHT', ''),
            'FORMAT:'.(string) $request->query('FORMAT', ''),
            'VERSION:'.(string) $request->query('VERSION', ''),
            'TRANSPARENT:'.(string) $request->query('TRANSPARENT', ''),
        ];

        return self::KEY_PREFIX.md5(implode('|', $parts));
    }

    private function normalizeBbox(string $bbox): string
    {
        if ($bbox === '') {
            return '';
        }

        $coords = array_map(
            static fn (string $value): string => number_format((float) $value, 2, '.', ''),
            explode(',', $bbox),
        );

        return implode(',', $coords);
    }

    private function parseDimension(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        return (int) $value;
    }
}
