<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Contracts\View\View;
use OfflineAgency\LaravelMapserver\MapServerManager;

final class MapViewer extends Page
{
    protected static ?string $navigationLabel = 'Map Viewer';

    protected static ?string $title = 'MapServer Viewer';

    protected static ?string $slug = 'mapserver/viewer';

    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'mapserver::filament.pages.map-viewer';

        return view($viewName, [
            'connections' => $this->connections,
            'selectedConnection' => $this->selectedConnection,
        ]);
    }

    /** @var array<int, array<string, mixed>> */
    public array $connections = [];

    public ?string $selectedConnection = null;

    public function mount(MapServerManager $manager): void
    {
        $maps = is_array(config('mapserver.maps')) ? config('mapserver.maps') : [];

        $this->connections = [];
        foreach (array_keys($maps) as $name) {
            $entry = is_array($maps[$name] ?? null) ? $maps[$name] : [];
            $this->connections[] = [
                'name' => (string) $name,
                'mapfile' => is_string($entry['mapfile'] ?? null) ? $entry['mapfile'] : '',
            ];
        }

        $this->selectedConnection = $manager->getDefaultConnection();
    }
}
