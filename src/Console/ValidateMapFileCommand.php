<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Console;

use Illuminate\Console\Command;
use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\MapServerManager;

use function Termwind\render;

final class ValidateMapFileCommand extends Command
{
    protected $signature = 'mapserver:validate {connection? : The map connection to validate}';

    protected $description = 'Validate a MapServer mapfile and report any errors';

    public function handle(MapServerManager $manager): int
    {
        $connection = is_string($this->argument('connection'))
            ? $this->argument('connection')
            : $manager->getDefaultConnection();

        $safeConnection = self::escape($connection);

        render("<div class='px-1 my-1 bg-blue-500 text-white font-bold'>Validating connection '{$safeConnection}'</div>");

        try {
            $loader = $manager->loader($connection);
        } catch (ExtensionNotLoadedException|MapFileNotFoundException|MapFileInvalidException $e) {
            $this->renderError($e->getMessage());

            return self::FAILURE;
        }

        if (! $loader->isLoaded()) {
            render("<div class='px-1 my-1 bg-yellow-500 text-black'>No mapfile configured for this connection.</div>");

            return self::FAILURE;
        }

        $path = self::escape((string) $loader->getMapFilePath());
        $layers = $manager->layers($connection);
        $layerCount = $layers->count();
        $layerLines = $layers->all()->map(fn ($layer): string => sprintf(
            '<li><span class="text-gray-400">%s</span> <span>%s</span> <span class="text-blue-400">[%s]</span> <span class="text-green-400">%s</span></li>',
            str_pad((string) $layer->index, 3, '0', STR_PAD_LEFT),
            self::escape($layer->name),
            $layer->type->value,
            $layer->status->value,
        ))->implode('');

        render(<<<HTML
            <div class="my-1">
                <div class="text-green-500">✓ Mapfile loaded: {$path}</div>
                <div class="text-gray-500">Layers: {$layerCount}</div>
                <ul>{$layerLines}</ul>
                <div class="mt-1 px-1 bg-green-500 text-white font-bold">Validation passed.</div>
            </div>
        HTML);

        return self::SUCCESS;
    }

    private function renderError(string $message): void
    {
        $safe = self::escape($message);
        render("<div class='px-1 my-1 bg-red-500 text-white font-bold'>{$safe}</div>");
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
