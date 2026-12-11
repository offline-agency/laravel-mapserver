<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;
use Symfony\Component\Console\Output\BufferedOutput;

use function Termwind\renderUsing;

function consoleFixture(string $name): string
{
    return (string) realpath(__DIR__.'/../Fixtures/'.$name);
}

/**
 * Runs an Artisan command and returns its exit code and the rendered output
 * (Termwind blocks included).
 *
 * @param  array<string, mixed>  $arguments
 * @return array{0: int, 1: string}
 */
function runConsole(string $command, array $arguments = []): array
{
    // render() writes to Termwind's own renderer (stdout) unless one is bound,
    // so capture both the command output and the Termwind blocks in one buffer.
    $buffer = new BufferedOutput;
    renderUsing($buffer);

    try {
        $exitCode = Artisan::call($command, $arguments, $buffer);
    } finally {
        renderUsing(null);
    }

    return [$exitCode, $buffer->fetch()];
}

/**
 * Writes a mapfile with no LAYER blocks to a per-process, per-test path.
 */
function emptyMapfile(): string
{
    $path = sys_get_temp_dir().'/mapserver-empty-'.getmypid().'-'.bin2hex(random_bytes(6)).'.map';
    file_put_contents($path, "MAP\n  NAME \"empty\"\n  SIZE 16 16\n  EXTENT 0 0 16 16\nEND\n");

    return $path;
}

describe('mapserver:layers', function () {
    it('renders a table with the layers of the connection', function () {
        config()->set('mapserver.maps.main.mapfile', consoleFixture('render.map'));

        [$exitCode, $output] = runConsole('mapserver:layers');

        expect($exitCode)->toBe(0)
            ->and($output)->toContain("Layers for 'main'")
            ->and($output)->toContain('left_half')
            ->and($output)->toContain('polygon');
    });

    it('prints the layers as JSON with --json', function () {
        config()->set('mapserver.maps.main.mapfile', consoleFixture('render.map'));

        [$exitCode, $output] = runConsole('mapserver:layers', ['--json' => true]);

        expect($exitCode)->toBe(0)
            ->and($output)->toContain('"name": "left_half"')
            ->and($output)->toContain('"type": "polygon"');
    });

    it('reports a connection whose mapfile has no layers', function () {
        $path = emptyMapfile();
        config()->set('mapserver.maps.empty', ['mapfile' => $path]);

        try {
            [$exitCode, $output] = runConsole('mapserver:layers', ['connection' => 'empty']);

            expect($exitCode)->toBe(0)
                ->and($output)->toContain("No layers found for connection 'empty'.");
        } finally {
            @unlink($path);
        }
    });
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

describe('mapserver:validate', function () {
    it('lists the layers and passes for a valid mapfile', function () {
        config()->set('mapserver.maps.main.mapfile', consoleFixture('render.map'));

        [$exitCode, $output] = runConsole('mapserver:validate');

        expect($exitCode)->toBe(0)
            ->and($output)->toContain("Validating connection 'main'")
            ->and($output)->toContain('Layers: 1')
            ->and($output)->toContain('000 left_half [polygon] on')
            ->and($output)->toContain('Validation passed.');
    });

    it('fails with the domain error when the mapfile does not exist', function () {
        $missing = sys_get_temp_dir().'/mapserver-missing-'.getmypid().'-'.bin2hex(random_bytes(6)).'.map';
        config()->set('mapserver.maps.main.mapfile', $missing);

        [$exitCode, $output] = runConsole('mapserver:validate');

        expect($exitCode)->toBe(1)
            ->and($output)->toContain('Map file not found');
    });

    it('fails when the connection has no mapfile configured', function () {
        config()->set('mapserver.maps.main.mapfile', '');

        [$exitCode, $output] = runConsole('mapserver:validate');

        expect($exitCode)->toBe(1)
            ->and($output)->toContain('No mapfile configured for this connection.');
    });
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('mapserver:validate fails with the extension error when MapScript is missing', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(false));
    config()->set('mapserver.maps.main.mapfile', '');

    [$exitCode, $output] = runConsole('mapserver:validate');

    expect($exitCode)->toBe(1)
        ->and($output)->toContain('The php_mapscript extension is not loaded.');
});

// InstallCommand::handle() calls callSilent('vendor:publish'), whose console
// components rebind Termwind to a NullOutput: every render() after the publish
// step (config path, temp dir, extension status) is swallowed. These tests pin
// what is observable today: exit code, header and the created temp directory.
it('mapserver:install completes when the MapScript extension is not loaded', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(false));
    $temp = sys_get_temp_dir().'/mapserver-install-'.getmypid().'-'.bin2hex(random_bytes(6));
    config()->set('mapserver.paths.temp', $temp);

    try {
        [$exitCode, $output] = runConsole('mapserver:install');

        expect($exitCode)->toBe(0)
            ->and($output)->toContain('Installing Laravel MapServer')
            ->and(is_dir($temp))->toBeTrue();
    } finally {
        @rmdir($temp);
    }
});

it('mapserver:install completes when the MapScript extension is loaded', function () {
    app()->instance(MapScriptExtension::class, new MapScriptExtension(true));
    $temp = sys_get_temp_dir().'/mapserver-install-'.getmypid().'-'.bin2hex(random_bytes(6));
    config()->set('mapserver.paths.temp', $temp);

    try {
        [$exitCode, $output] = runConsole('mapserver:install');

        expect($exitCode)->toBe(0)
            ->and($output)->toContain('Installing Laravel MapServer')
            ->and(is_dir($temp))->toBeTrue();
    } finally {
        @rmdir($temp);
    }
});
