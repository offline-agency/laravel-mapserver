<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Exceptions\RenderException;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\OgcRequestFactory;
use OfflineAgency\LaravelMapserver\Services\RequestedMapFile;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsGetMapTileCache;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;

/*
 * WMS tile cache, the WMS/WFS handlers' cache and error paths against the
 * real binding, and the per-request mapfile resolver's contract check.
 */

/**
 * A loader that satisfies the contract but is not the MapScript-backed MapFileLoader.
 */
function ogcCoverageContractLoader(?string $path): MapFileLoaderInterface
{
    return new class($path) implements MapFileLoaderInterface
    {
        public function __construct(private readonly ?string $path) {}

        public function load(string $path): MapFileLoaderInterface
        {
            return $this;
        }

        public function isLoaded(): bool
        {
            return $this->path !== null;
        }

        public function getMapFilePath(): ?string
        {
            return $this->path;
        }
    };
}

/**
 * A MapFileLoaderInterface implementation that is not this package's MapFileLoader.
 */
abstract class MapFileLoaderStub implements MapFileLoaderInterface
{
    public function load(string $path): MapFileLoaderInterface
    {
        return $this;
    }

    public function isLoaded(): bool
    {
        return true;
    }

    public function getMapFilePath(): ?string
    {
        return '/custom/loader.map';
    }
}

/**
 * @param  array<string, string>  $query
 */
function ogcCoverageGetMap(array $query = []): Request
{
    return Request::create('/mapserver/wms', 'GET', $query + [
        'SERVICE' => 'WMS',
        'REQUEST' => 'GetMap',
        'VERSION' => '1.3.0',
        'LAYERS' => 'countries',
        'STYLES' => '',
        'CRS' => 'EPSG:4326',
        'BBOX' => '-90,-180,90,180',
        'WIDTH' => '512',
        'HEIGHT' => '512',
        'FORMAT' => 'image/png',
    ]);
}

describe('WmsGetMapTileCache', function () {
    beforeEach(function () {
        $this->cache = new WmsGetMapTileCache(ogcCoverageContractLoader('/maps/a.map'), true, 120, [256, 512]);
    });

    it('exposes whether it is enabled and its ttl', function () {
        expect($this->cache->isEnabled())->toBeTrue()
            ->and($this->cache->ttl())->toBe(120)
            ->and((new WmsGetMapTileCache(ogcCoverageContractLoader(null), false, 5))->isEnabled())->toBeFalse();
    });

    it('caches only square GetMap requests of a configured tile size', function (array $query, bool $cacheable) {
        expect($this->cache->isCacheable(ogcCoverageGetMap($query)))->toBe($cacheable);
    })->with([
        '512 tile' => [[], true],
        '256 tile' => [['WIDTH' => '256', 'HEIGHT' => '256'], true],
        'lowercase request' => [['REQUEST' => 'getmap'], true],
        'GetCapabilities' => [['REQUEST' => 'GetCapabilities'], false],
        'non-square' => [['HEIGHT' => '256'], false],
        'size not configured' => [['WIDTH' => '1024', 'HEIGHT' => '1024'], false],
        'non-numeric width' => [['WIDTH' => 'big'], false],
    ]);

    it('lets the cache-busting parameters bypass the cache', function (array $query, bool $bypass) {
        expect($this->cache->shouldBypassCache(ogcCoverageGetMap($query)))->toBe($bypass);
    })->with([
        'plain' => [[], false],
        '_ts' => [['_ts' => '1'], true],
        'TIME' => [['TIME' => '2026-01-01'], true],
        'nocache' => [['nocache' => ''], true],
    ]);

    it('stores and returns a tile for a cacheable request', function () {
        $request = ogcCoverageGetMap();

        expect($this->cache->get($request))->toBeNull();

        $this->cache->put($request, 'tile-bytes', 'image/png');

        expect($this->cache->get($request))->toBe(['body' => 'tile-bytes', 'contentType' => 'image/png'])
            ->and($this->cache->get(ogcCoverageGetMap(['_ts' => '1'])))->toBeNull();
    });

    it('does not store a request that is not cacheable', function () {
        $request = ogcCoverageGetMap(['WIDTH' => '300', 'HEIGHT' => '300']);
        $this->cache->put($request, 'tile-bytes', 'image/png');

        expect(cache()->has($this->cache->buildKey($request)))->toBeFalse()
            ->and($this->cache->get($request))->toBeNull();
    });

    it('builds keys that ignore sub-centimetre BBOX noise but not the other parameters', function () {
        $key = $this->cache->buildKey(ogcCoverageGetMap(['BBOX' => '1.001,2,3,4']));

        expect($key)->toStartWith('mapserver:wms-tile:')
            ->and($this->cache->buildKey(ogcCoverageGetMap(['BBOX' => '1.004,2.0,3.00,4'])))->toBe($key)
            ->and($this->cache->buildKey(ogcCoverageGetMap(['BBOX' => '1.01,2,3,4'])))->not->toBe($key)
            ->and($this->cache->buildKey(ogcCoverageGetMap(['BBOX' => '1.001,2,3,4', 'LAYERS' => 'other'])))->not->toBe($key)
            ->and($this->cache->buildKey(ogcCoverageGetMap(['BBOX' => '1.001,2,3,4', 'CRS' => 'EPSG:3857'])))->not->toBe($key)
            ->and($this->cache->buildKey(ogcCoverageGetMap(['BBOX' => ''])))->not->toBe($key);
    });

    it('keys tiles on the mapfile and on SRS (WMS 1.1) as well as CRS (WMS 1.3)', function () {
        $otherMap = new WmsGetMapTileCache(ogcCoverageContractLoader('/maps/b.map'), true, 120);
        $noMap = new WmsGetMapTileCache(ogcCoverageContractLoader(null), true, 120);
        $wms11 = Request::create('/wms', 'GET', ['REQUEST' => 'GetMap', 'SRS' => 'EPSG:4326']);
        $wms13 = Request::create('/wms', 'GET', ['REQUEST' => 'GetMap', 'CRS' => 'EPSG:4326']);

        expect($otherMap->buildKey(ogcCoverageGetMap()))->not->toBe($this->cache->buildKey(ogcCoverageGetMap()))
            ->and($noMap->buildKey(ogcCoverageGetMap()))->not->toBe($this->cache->buildKey(ogcCoverageGetMap()))
            ->and($this->cache->buildKey($wms11))->toBe($this->cache->buildKey($wms13));
    });
});

describe('RequestedMapFile', function () {
    it('keeps the default loader, of any implementation, when the request names no valid mapfile', function () {
        $default = ogcCoverageContractLoader('/maps/a.map');

        expect((new RequestedMapFile(__DIR__.'/../Fixtures'))->resolve(Request::create('/wms'), $default))->toBe($default);
    });

    it('refuses a loader that cannot reach the MapScript map object', function () {
        RequestedMapFile::mapObj(ogcCoverageContractLoader('/maps/a.map'));
    })->throws(LogicException::class, 'OGC handlers need a loader whose getMapObj() returns the MapScript mapObj');

    it('refuses a loader whose getMapObj() returns something else', function () {
        RequestedMapFile::mapObj(new class extends MapFileLoaderStub
        {
            public function getMapObj(): mixed
            {
                return new stdClass;
            }
        });
    })->throws(LogicException::class, 'OGC handlers need a loader whose getMapObj() returns the MapScript mapObj');

    it('serves WMS requests through a custom loader that exposes getMapObj(), as v0.0.7 did', function () {
        $map = new mapObj((string) realpath(__DIR__.'/../Fixtures/wms.map'));
        $custom = new class($map) extends MapFileLoaderStub
        {
            public function __construct(private readonly mapObj $map) {}

            public function getMapObj(): mapObj
            {
                return $this->map;
            }
        };

        $response = (new WmsHandler($custom, new OgcRequestFactory, new WmsGetMapTileCache($custom, false, 60)))
            ->handleRequest(Request::create('/wms', 'GET', ['SERVICE' => 'WMS', 'REQUEST' => 'GetCapabilities', 'VERSION' => '1.3.0']));

        expect($response->getStatusCode())->toBe(200)
            ->and((string) $response->getContent())->toContain('WMS_Capabilities');
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
});

describe('WmsHandler with the tile cache enabled', function () {
    beforeEach(function () {
        if (! extension_loaded('mapscript')) {
            return; // the tests below are skipped
        }

        $this->loader = (new MapFileLoader)->load((string) realpath(__DIR__.'/../Fixtures/wms.map'));
        $this->tileCache = new WmsGetMapTileCache($this->loader, true, 90, [512]);
    });

    it('renders a cacheable tile, stores it and marks the response immutable', function () {
        $handler = new WmsHandler($this->loader, new OgcRequestFactory, $this->tileCache);
        $request = ogcCoverageGetMap();

        $response = $handler->handleRequest($request);
        $png = Png::decode((string) $response->getContent());

        expect($response->getStatusCode())->toBe(200)
            ->and($response->headers->get('Content-Type'))->toBe('image/png')
            ->and($response->headers->get('Cache-Control'))->toContain('max-age=90')
            ->and($response->headers->get('Cache-Control'))->toContain('immutable')
            ->and($response->headers->get('Cache-Control'))->toContain('public')
            ->and([$png->width, $png->height])->toBe([512, 512])
            ->and($this->tileCache->get($request))->toBe([
                'body' => $response->getContent(),
                'contentType' => 'image/png',
            ]);
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

    it('answers a cached tile without dispatching to MapServer', function () {
        $handler = new WmsHandler($this->loader, new OgcRequestFactory, $this->tileCache, 'private');
        $request = ogcCoverageGetMap();
        $this->tileCache->put($request, 'cached-tile', 'image/x-cached');

        $response = $handler->handleRequest($request);

        expect($response->getStatusCode())->toBe(200)
            ->and($response->getContent())->toBe('cached-tile')
            ->and($response->headers->get('Content-Type'))->toBe('image/x-cached')
            ->and($response->headers->get('Cache-Control'))->toContain('private')
            ->and($response->headers->get('Cache-Control'))->toContain('max-age=90');
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

    it('keys cached tiles on the per-request ?map= mapfile, not on the default one', function () {
        $root = sys_get_temp_dir().'/mapserver-tile-map-'.getmypid().'-'.bin2hex(random_bytes(4));
        mkdir($root);
        $root = (string) realpath($root);
        $fixture = (string) realpath(__DIR__.'/../Fixtures/wms.map');
        copy($fixture, "{$root}/a.map");
        copy($fixture, "{$root}/b.map");

        try {
            $default = (new MapFileLoader)->load("{$root}/a.map");
            $cache = new WmsGetMapTileCache($default, true, 90, [512]);
            $handler = new WmsHandler($default, new OgcRequestFactory, $cache, 'public', $root);
            $cache->put(ogcCoverageGetMap(), 'tile-from-a.map', 'image/png');

            $fromA = $handler->handleRequest(ogcCoverageGetMap(['map' => "{$root}/a.map"]));
            $fromB = $handler->handleRequest(ogcCoverageGetMap(['map' => "{$root}/b.map"]));

            expect($fromA->getContent())->toBe('tile-from-a.map')
                ->and($fromB->getContent())->not->toBe('tile-from-a.map')
                ->and(Png::decode((string) $fromB->getContent())->width)->toBe(512)
                ->and($cache->get(ogcCoverageGetMap(['map' => "{$root}/b.map"]), "{$root}/b.map"))
                ->toBe(['body' => $fromB->getContent(), 'contentType' => 'image/png']);
        } finally {
            array_map('unlink', (array) glob("{$root}/*.map"));
            rmdir($root);
        }
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

    it('answers a cache hit for a per-request mapfile without parsing it', function () {
        $root = sys_get_temp_dir().'/mapserver-tile-hit-'.getmypid().'-'.bin2hex(random_bytes(4));
        mkdir($root);
        $root = (string) realpath($root);
        // Not a valid mapfile: parsing it would throw.
        file_put_contents("{$root}/broken.map", "MAP\n  NOT_A_KEYWORD\nEND\n");

        try {
            $cache = new WmsGetMapTileCache($this->loader, true, 90, [512]);
            $handler = new WmsHandler($this->loader, new OgcRequestFactory, $cache, 'public', $root);
            $request = ogcCoverageGetMap(['map' => "{$root}/broken.map"]);
            $cache->put($request, 'cached-for-broken', 'image/png', "{$root}/broken.map");

            expect($handler->handleRequest($request)->getContent())->toBe('cached-for-broken');
        } finally {
            unlink("{$root}/broken.map");
            rmdir($root);
        }
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

    it('reads the mapfile root from config when the handler is built without one, as v0.0.7 did', function () {
        $root = sys_get_temp_dir().'/mapserver-tile-cfg-'.getmypid().'-'.bin2hex(random_bytes(4));
        mkdir($root);
        $root = (string) realpath($root);
        copy((string) realpath(__DIR__.'/../Fixtures/wms.map'), "{$root}/c.map");

        try {
            $cache = new WmsGetMapTileCache($this->loader, true, 90, [512]);
            $handler = new WmsHandler($this->loader, new OgcRequestFactory, $cache);
            $request = ogcCoverageGetMap(['map' => "{$root}/c.map"]);
            $cache->put($request, 'tile-for-c.map', 'image/png', "{$root}/c.map");

            config(['mapserver.paths.mapfile_root' => '/nonexistent-root']);
            $outsideRoot = $handler->handleRequest($request)->getContent();

            config(['mapserver.paths.mapfile_root' => $root]);
            $insideRoot = $handler->handleRequest($request)->getContent();

            expect($outsideRoot)->not->toBe('tile-for-c.map')
                ->and($insideRoot)->toBe('tile-for-c.map');
        } finally {
            unlink("{$root}/c.map");
            rmdir($root);
        }
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

    it('renders a cache-busted tile again instead of serving the stored one', function () {
        $handler = new WmsHandler($this->loader, new OgcRequestFactory, $this->tileCache);
        $this->tileCache->put(ogcCoverageGetMap(), 'stale-tile', 'image/png');

        $response = $handler->handleRequest(ogcCoverageGetMap(['nocache' => '1']));

        expect($response->getContent())->not->toBe('stale-tile')
            ->and(Png::decode((string) $response->getContent())->width)->toBe(512);
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
});

describe('WfsHandler error path', function () {
    it('wraps a MapScript exception from OWSDispatch and resets the output buffer', function () {
        $loader = (new MapFileLoader)->load((string) realpath(__DIR__.'/../Fixtures/wfs-features.map'));
        $handler = new WfsHandler($loader, new OgcRequestFactory);

        expect(fn () => $handler->handleRequest(Request::create('/mapserver/wfs', 'GET', [
            'SERVICE' => 'WFS',
            'REQUEST' => 'GetFeature',
            'VERSION' => '1.0.0',
            'TYPENAME' => 'points',
            'BBOX' => 'a,b',
        ])))->toThrow(RenderException::class, 'Wrong number of arguments for BBOX');

        // The stdout buffer was reset: the next request is answered cleanly.
        $response = $handler->handleRequest(Request::create('/mapserver/wfs', 'GET', [
            'SERVICE' => 'WFS',
            'REQUEST' => 'GetCapabilities',
            'VERSION' => '2.0.0',
        ]));

        expect($response->getStatusCode())->toBe(200)
            ->and((string) $response->getContent())->toStartWith('<?xml')
            ->and((string) $response->getContent())->toContain('WFS_Capabilities');
    })->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
});
