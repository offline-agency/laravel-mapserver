<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Console;

use Illuminate\Console\Command;
use OfflineAgency\LaravelMapserver\MapServerManager;

final class ListLayersCommand extends Command
{
    protected $signature = 'mapserver:layers {connection? : The map connection to list layers for}';

    protected $description = 'List all layers in a MapServer mapfile';

    public function handle(MapServerManager $manager): int
    {
        $connection = is_string($this->argument('connection'))
            ? $this->argument('connection')
            : $manager->getDefaultConnection();

        try {
            $layers = $manager->layers($connection)->all();
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($layers->isEmpty()) {
            $this->warn('No layers found.');

            return self::SUCCESS;
        }

        $rows = $layers->map(fn ($layer) => [
            $layer->index,
            $layer->name,
            $layer->type->value,
            $layer->status->value,
            $layer->connectionType !== null ? $layer->connectionType->value : '-',
            $layer->projection !== null ? $layer->projection->definition : '-',
        ])->toArray();

        $this->table(
            ['#', 'Name', 'Type', 'Status', 'Connection', 'Projection'],
            $rows,
        );

        return self::SUCCESS;
    }
}
