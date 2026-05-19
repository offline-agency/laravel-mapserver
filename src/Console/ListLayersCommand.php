<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Console;

use Illuminate\Console\Command;
use OfflineAgency\LaravelMapserver\MapServerManager;

use function Termwind\render;

final class ListLayersCommand extends Command
{
    protected $signature = 'mapserver:layers {connection? : The map connection to list layers for} {--json : Output the result as JSON}';

    protected $description = 'List all layers in a MapServer mapfile';

    public function handle(MapServerManager $manager): int
    {
        $connection = is_string($this->argument('connection'))
            ? $this->argument('connection')
            : $manager->getDefaultConnection();

        try {
            $layers = $manager->layers($connection)->all();
        } catch (\Throwable $e) {
            $safe = self::escape($e->getMessage());
            render("<div class='px-1 my-1 bg-red-500 text-white font-bold'>{$safe}</div>");

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line((string) json_encode(
                $layers->map(fn ($layer) => $layer->toArray())->values()->all(),
                JSON_PRETTY_PRINT,
            ));

            return self::SUCCESS;
        }

        $safeConnection = self::escape($connection);

        if ($layers->isEmpty()) {
            render("<div class='px-1 my-1 bg-yellow-500 text-black'>No layers found for connection '{$safeConnection}'.</div>");

            return self::SUCCESS;
        }

        $rows = $layers->map(fn ($layer): string => sprintf(
            '<tr><td>%d</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
            $layer->index,
            self::escape($layer->name),
            $layer->type->value,
            $layer->status->value,
            $layer->connectionType !== null ? $layer->connectionType->value : '-',
            self::escape($layer->projection !== null ? $layer->projection->definition : '-'),
        ))->implode('');

        render(<<<HTML
            <div class="my-1">
                <div class="px-1 bg-blue-500 text-white font-bold">Layers for '{$safeConnection}'</div>
                <table>
                    <thead>
                        <tr><th>#</th><th>Name</th><th>Type</th><th>Status</th><th>Connection</th><th>Projection</th></tr>
                    </thead>
                    <tbody>{$rows}</tbody>
                </table>
            </div>
        HTML);

        return self::SUCCESS;
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
