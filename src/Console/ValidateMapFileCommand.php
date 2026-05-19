<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Console;

use Illuminate\Console\Command;
use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;
use OfflineAgency\LaravelMapserver\MapServerManager;

final class ValidateMapFileCommand extends Command
{
    protected $signature = 'mapserver:validate {connection? : The map connection to validate}';

    protected $description = 'Validate a MapServer mapfile and report any errors';

    public function handle(MapServerManager $manager): int
    {
        $connection = is_string($this->argument('connection'))
            ? $this->argument('connection')
            : $manager->getDefaultConnection();

        $this->info("Validating connection: {$connection}");

        try {
            $loader = $manager->loader($connection);
        } catch (ExtensionNotLoadedException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (MapFileNotFoundException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        } catch (MapFileInvalidException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (! $loader->isLoaded()) {
            $this->warn('No mapfile configured for this connection.');

            return self::FAILURE;
        }

        $this->info('Mapfile loaded successfully: '.$loader->getMapFilePath());

        $layers = $manager->layers($connection);
        $this->info("Layers found: {$layers->count()}");

        $layers->all()->each(function ($layer) {
            $status = $layer->status->value;
            $this->line("  - {$layer->name} ({$layer->type->value}, status: {$status})");
        });

        $this->newLine();
        $this->info('Validation passed.');

        return self::SUCCESS;
    }
}
