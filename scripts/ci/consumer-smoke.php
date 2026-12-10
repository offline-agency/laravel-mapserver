<?php

declare(strict_types=1);

/*
 * Runtime smoke test from the point of view of a consumer application.
 *
 * The package is installed into a separate Composer project (path
 * repository), so Laravel discovers it from vendor/composer/installed.json
 * exactly as it does in an application such as Author. The script then boots
 * a Laravel application (Testbench) with the discovered provider and checks,
 * with the real MapScript extension:
 *
 *  - package discovery of the service provider and the facade alias;
 *  - native rendering of tests/Fixtures/render.map (PNG, size, pixels);
 *  - a WMS GetCapabilities through the container-built WmsHandler;
 *  - the WmsUrlBuilder/WmtsUrlBuilder/ConnectionType surface Author uses.
 *
 * It does not need Pest or PHPUnit, so it also runs where no Pest release can
 * be installed (PHP 8.6 with Laravel 12).
 *
 * Usage: php scripts/ci/consumer-smoke.php <consumer-dir> <package-dir>
 */

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;
use Illuminate\Http\Request;
use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Facades\MapServer;
use OfflineAgency\LaravelMapserver\MapServerManager;
use OfflineAgency\LaravelMapserver\MapServerServiceProvider;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;
use OfflineAgency\LaravelMapserver\Tests\Support\Png;
use OfflineAgency\LaravelMapserver\WmsUrlBuilder;
use OfflineAgency\LaravelMapserver\WmtsUrlBuilder;
use Orchestra\Testbench\Foundation\Application as Testbench;

[, $consumer, $package] = $argv + [null, null, null];

if (! is_string($consumer) || ! is_string($package) || ! is_dir($consumer.'/vendor') || ! is_dir($package.'/src')) {
    fwrite(STDERR, "Usage: php {$argv[0]} <consumer-dir> <package-dir>\n");
    exit(2);
}

require $consumer.'/vendor/autoload.php';
require_once $package.'/tests/Support/Png.php';

$failures = 0;
$check = static function (bool $ok, string $what) use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ').$what.PHP_EOL;
    $failures += $ok ? 0 : 1;
};

// 1. Package discovery, as Laravel performs it in a consumer application.
$manifest = new PackageManifest(new Filesystem, $consumer, sys_get_temp_dir().'/mapserver-smoke-packages-'.getmypid().'.php');
$manifest->vendorPath = $consumer.'/vendor';
$check(in_array(MapServerServiceProvider::class, $manifest->providers(), true), 'package discovery registers '.MapServerServiceProvider::class);
$check(($manifest->aliases()['MapServer'] ?? null) === MapServer::class, 'package discovery registers the MapServer facade alias');
@unlink(sys_get_temp_dir().'/mapserver-smoke-packages-'.getmypid().'.php');

// 2. Boot a Laravel application with the discovered provider.
$app = Testbench::create(options: [
    'extra' => ['providers' => array_values(array_intersect($manifest->providers(), [MapServerServiceProvider::class])), 'dont-discover' => ['*']],
]);
$app['config']->set('mapserver.maps.main.mapfile', $package.'/tests/Fixtures/render.map');

printf("PHP %s, Laravel %s, MapScript %s\n", PHP_VERSION, $app->version(), extension_loaded('mapscript') ? MS_VERSION : 'not loaded');
$check($app->providerIsLoaded(MapServerServiceProvider::class), 'the service provider is loaded by the application');
$check(mapserver() instanceof MapServerManager, 'the mapserver() helper resolves the manager');

// 3. Native rendering of the local fixture.
$image = mapserver()->renderer()->render();
$png = Png::decode($image->bytes);
$check($image->mimeType === 'image/png' && $png->width === 64 && $png->height === 48, 'render.map renders as a 64x48 PNG');
$check($png->rgb(8, 24) === [255, 0, 0] && $png->rgb(56, 24) === [255, 255, 255], 'rendered pixels: red left half, white right half');

// 4. OGC WMS through the container-built handler.
$app['config']->set('mapserver.maps.main.mapfile', $package.'/tests/Fixtures/wms.map');
$app->forgetInstance(MapServerManager::class);
$response = $app->make(WmsHandler::class)->handleRequest(Request::create('/wms', 'GET', ['SERVICE' => 'WMS', 'REQUEST' => 'GetCapabilities', 'VERSION' => '1.3.0']));
$check($response->getStatusCode() === 200 && str_contains((string) $response->getContent(), 'WMS_Capabilities'), 'WMS GetCapabilities through WmsHandler');

// 5. The surface Author v0.0.7 uses.
$check(ConnectionType::PostGIS->toMapScript() === 6 && MS_POSTGIS === 6, 'ConnectionType::PostGIS->toMapScript() === MS_POSTGIS === 6');
$masked = WmsUrlBuilder::make('https://maps.example.test/wms?_t=abc%2Fdef')->layers(['roads'])->getMap();
$check(str_starts_with($masked, 'https://maps.example.test/wms?_t=abc%2Fdef&') && substr_count($masked, '?') === 1, 'WmsUrlBuilder keeps an encoded masked query string and appends with &');
$tile = WmtsUrlBuilder::make('https://tiles.example.test/wmts/')->layer('ortho')->getTileTemplate();
$check($tile === 'https://tiles.example.test/wmts/ortho/default/EPSG:3857/{z}/{x}/{y}.png', 'WmtsUrlBuilder RESTful template');

echo $failures === 0 ? "Consumer smoke test passed.\n" : "{$failures} check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
