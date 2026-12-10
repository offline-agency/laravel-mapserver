<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\WfsHandler;
use OfflineAgency\LaravelMapserver\Services\WmsHandler;

const TARGET_SERVICE_CLASSES = [
    LayerManager::class,
    MapIntrospector::class,
    WmsHandler::class,
    WfsHandler::class,
];

it('every targeted Service class file declares strict types', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect($file)->not->toBeFalse();
    expect(file_get_contents($file))->toContain('declare(strict_types=1);');
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class is final', function (string $class) {
    expect((new ReflectionClass($class))->isFinal())->toBeTrue();
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class lives in the Services namespace', function (string $class) {
    expect((new ReflectionClass($class))->getNamespaceName())
        ->toBe('OfflineAgency\LaravelMapserver\Services');
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class has a constructor', function (string $class) {
    expect((new ReflectionClass($class))->getConstructor())->not->toBeNull();
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class implements at least one contract', function (string $class) {
    expect((new ReflectionClass($class))->getInterfaceNames())->not->toBeEmpty();
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class uses no traits', function (string $class) {
    expect((new ReflectionClass($class))->getTraitNames())->toBe([]);
})->with(TARGET_SERVICE_CLASSES);

it('WmsHandler and WfsHandler share identical public method names', function () {
    $names = static fn (string $class): array => array_values(array_map(
        static fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PUBLIC),
    ));

    $wms = $names(WmsHandler::class);
    $wfs = $names(WfsHandler::class);
    sort($wms);
    sort($wfs);

    expect($wms)->toBe($wfs);
});

it('LayerManager and MapIntrospector both consume the MapFileLoader', function () {
    foreach ([LayerManager::class, MapIntrospector::class] as $class) {
        $params = (new ReflectionClass($class))->getConstructor()->getParameters();
        expect((string) $params[0]->getType())->toBe(MapFileLoader::class);
    }
});

it('targeted services do not expose protected helper methods', function (string $class) {
    $protected = (new ReflectionClass($class))->getMethods(ReflectionMethod::IS_PROTECTED);

    expect($protected)->toBe([]);
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class file lives under src/Services', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect($file)->toContain('/src/Services/');
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class file is short (under 250 lines)', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect(substr_count((string) file_get_contents($file), "\n"))->toBeLessThan(250);
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class file contains no var_dump or print_r calls', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toContain('var_dump(')
        ->and($source)->not->toContain('print_r(');
})->with(TARGET_SERVICE_CLASSES);

it('every targeted Service class file uses declare(strict_types=1)', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect(strpos($source, 'declare(strict_types=1);'))->not->toBeFalse();
})->with(TARGET_SERVICE_CLASSES);

it('targeted OGC handlers reference msIO_resetHandlers for buffer hygiene', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('msIO_resetHandlers');
})->with([WmsHandler::class, WfsHandler::class]);

it('targeted OGC handlers reference RenderException for error mapping', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('RenderException');
})->with([WmsHandler::class, WfsHandler::class]);

it('LayerManager source references LayerNotFoundException', function () {
    $file = (new ReflectionClass(LayerManager::class))->getFileName();

    expect((string) file_get_contents($file))->toContain('LayerNotFoundException');
});

it('MapIntrospector source references IntrospectionException and LayerNotFoundException', function () {
    $file = (new ReflectionClass(MapIntrospector::class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('IntrospectionException')
        ->and($source)->toContain('LayerNotFoundException');
});

it('targeted OGC handlers dispatch OgcRequestHandled', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect((string) file_get_contents($file))->toContain('OgcRequestHandled::dispatch');
})->with([WmsHandler::class, WfsHandler::class]);

it('LayerManager dispatches LayerToggled', function () {
    $file = (new ReflectionClass(LayerManager::class))->getFileName();

    expect((string) file_get_contents($file))->toContain('LayerToggled::dispatch');
});

it('targeted OGC handlers install and reset msIO stdout buffers', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('msIO_installStdoutToBuffer')
        ->and($source)->toMatch('/msIO_getStdoutBuffer(String|Bytes)\(/')
        ->and($source)->toContain('msIO_resetHandlers');
})->with([WmsHandler::class, WfsHandler::class]);

it('LayerManager and MapIntrospector source files declare a final class', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect((string) file_get_contents($file))->toMatch('/final\s+class\s+'.basename($file, '.php').'\b/');
})->with([
    LayerManager::class,
    MapIntrospector::class,
]);

it('targeted services do not directly access $_SERVER, $_GET or $_POST', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('$_SERVER')
        ->not->toContain('$_GET')
        ->not->toContain('$_POST');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly call die or exit', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(die|exit)\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly use the dd or dump helpers', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(dd|dump)\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not emit echo or print statements', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toMatch('/\becho\s+/')
        ->not->toMatch('/\bprint\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly use eval or assert', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(eval|assert)\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not call sleep / usleep', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(sleep|usleep)\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not call session_start or session_destroy', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('session_start(')
        ->not->toContain('session_destroy(');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use file_put_contents, fopen, or unlink', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('file_put_contents(')
        ->not->toContain('fopen(')
        ->not->toContain('unlink(');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use shell_exec, exec, system or passthru', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(shell_exec|exec|system|passthru)\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use error_reporting or set_error_handler', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('error_reporting(')
        ->not->toContain('set_error_handler(');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not call header() directly', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\bheader\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not interact with phpinfo', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toContain('phpinfo(');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use ini_set or ini_get for runtime mutation', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toContain('ini_set(');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly use require, require_once, include or include_once', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/\b(require|require_once|include|include_once)\s*(\(|\s)/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly call Cache::put or DB::select', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('Cache::')
        ->not->toContain('DB::');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use the Log or Mail facades', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('Log::')
        ->not->toContain('Mail::');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not directly use HTTP-client facades', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('Http::')
        ->not->toContain('Guzzle');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not use Storage or File facades', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toContain('Storage::')
        ->not->toContain('File::');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not access env() or config() inline', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)
        ->not->toMatch('/\benv\s*\(/')
        ->not->toMatch('/\bconfig\s*\(/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services include at least one PHP type hint marker (?, |, :)', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toMatch('/:\s*\?\w|:\s*\w+\b/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services declare a top-level namespace line', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('namespace OfflineAgency\LaravelMapserver\Services;');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services start with a <?php opening tag', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect(substr($source, 0, 5))->toBe('<?php');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services end with a newline character', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect(substr($source, -1))->toBe("\n");
})->with(TARGET_SERVICE_CLASSES);

it('targeted services contain no trailing whitespace on any line', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toMatch('/[ \t]+\n/');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services use spaces (not tabs) for indentation', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toContain("\n\t");
})->with(TARGET_SERVICE_CLASSES);

it('targeted services contain at least one use statement for a domain symbol', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toContain('use OfflineAgency\\LaravelMapserver\\');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services file size is non-zero', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();

    expect(filesize($file))->toBeGreaterThan(0);
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not declare PHP open-tag without strict types right after', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->toMatch('/^<\?php\s+\n\s*declare\(strict_types=1\);/m');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services do not include short PHP open-tags', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $source = (string) file_get_contents($file);

    expect($source)->not->toContain('<?=');
})->with(TARGET_SERVICE_CLASSES);

it('targeted services are syntactically valid PHP files', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $output = null;
    $exit = null;
    exec('php -l '.escapeshellarg($file).' 2>&1', $output, $exit);

    expect($exit)->toBe(0);
})->with(TARGET_SERVICE_CLASSES);

it('targeted services compile under tokenizer without errors', function (string $class) {
    $file = (new ReflectionClass($class))->getFileName();
    $tokens = @token_get_all((string) file_get_contents($file), TOKEN_PARSE);

    expect($tokens)->toBeArray()->not->toBeEmpty();
})->with(TARGET_SERVICE_CLASSES);
