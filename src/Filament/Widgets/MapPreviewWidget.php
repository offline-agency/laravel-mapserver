<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use OfflineAgency\LaravelMapserver\MapServerManager;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;

final class MapPreviewWidget extends Widget
{
    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'mapserver::filament.widgets.map-preview';

        return view($viewName);
    }

    /**
     * @return array{connection: string, mapfile: string|null, extension: bool}
     */
    public function getPreview(): array
    {
        /** @var MapServerManager $manager */
        $manager = app(MapServerManager::class);
        $connection = $manager->getDefaultConnection();
        $mapfile = config("mapserver.maps.{$connection}.mapfile");

        return [
            'connection' => $connection,
            'mapfile' => is_string($mapfile) ? $mapfile : null,
            'extension' => app(MapScriptExtension::class)->isLoaded(),
        ];
    }
}
