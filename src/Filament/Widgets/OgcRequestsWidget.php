<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;

final class OgcRequestsWidget extends Widget
{
    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'mapserver::filament.widgets.ogc-requests';

        return view($viewName);
    }

    /**
     * @return array{enabled: bool, prefix: string, wms: string, wfs: string}
     */
    public function getEndpoints(): array
    {
        $enabled = (bool) config('mapserver.ogc.enabled', false);
        $prefix = is_string(config('mapserver.ogc.prefix')) ? config('mapserver.ogc.prefix') : 'mapserver';

        return [
            'enabled' => $enabled,
            'prefix' => $prefix,
            'wms' => "/{$prefix}/wms",
            'wfs' => "/{$prefix}/wfs",
        ];
    }
}
