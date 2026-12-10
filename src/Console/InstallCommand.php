<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;

use function Termwind\render;
use function Termwind\renderUsing;

final class InstallCommand extends Command
{
    protected $signature = 'mapserver:install {--force : Overwrite existing config file}';

    protected $description = 'Install Laravel MapServer: publish config, create paths, verify the mapscript extension';

    public function handle(Filesystem $files, MapScriptExtension $extension): int
    {
        render("<div class='px-1 my-1 bg-blue-500 text-white font-bold'>Installing Laravel MapServer</div>");

        $this->callSilent('vendor:publish', [
            '--tag' => 'mapserver-config',
            '--force' => (bool) $this->option('force'),
        ]);

        // Running the nested command points Termwind at its silent output;
        // point it back at this command's output.
        renderUsing($this->output);

        $configPublished = self::escape(config_path('mapserver.php'));
        render("<div>✓ Config published to <span class='text-blue-400'>{$configPublished}</span></div>");

        $tempPath = is_string(config('mapserver.paths.temp')) ? config('mapserver.paths.temp') : storage_path('mapserver/tmp');
        $safeTempPath = self::escape($tempPath);
        if (! $files->isDirectory($tempPath)) {
            $files->makeDirectory($tempPath, 0o755, true);
            render("<div>✓ Created temp directory <span class='text-blue-400'>{$safeTempPath}</span></div>");
        } else {
            render("<div class='text-gray-500'>✓ Temp directory exists at {$safeTempPath}</div>");
        }

        if ($extension->isLoaded()) {
            render("<div class='text-green-500'>✓ php_mapscript extension loaded</div>");
        } else {
            render("<div class='text-yellow-500'>⚠ php_mapscript extension not loaded — see docs/mapscript-setup.md</div>");
        }

        render("<div class='mt-1 px-1 bg-green-500 text-white font-bold'>Installation complete.</div>");

        return self::SUCCESS;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
