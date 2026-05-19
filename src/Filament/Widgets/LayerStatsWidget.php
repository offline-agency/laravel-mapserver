<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Contracts\View\View;
use OfflineAgency\LaravelMapserver\MapServerManager;

final class LayerStatsWidget extends Widget
{
    public function render(): View
    {
        /** @var view-string $viewName */
        $viewName = 'mapserver::filament.widgets.layer-stats';

        return view($viewName, $this->getViewData());
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [];
    }

    /**
     * @return array{total: int, enabled: int, byType: array<string, int>}
     */
    public function getStats(): array
    {
        try {
            /** @var MapServerManager $manager */
            $manager = app(MapServerManager::class);
            $layers = $manager->layers()->all();

            $byType = [];
            $enabled = 0;
            foreach ($layers as $layer) {
                $byType[$layer->type->value] = ($byType[$layer->type->value] ?? 0) + 1;
                if ($layer->status->value === 'on' || $layer->status->value === 'default') {
                    $enabled++;
                }
            }

            return [
                'total' => $layers->count(),
                'enabled' => $enabled,
                'byType' => $byType,
            ];
        } catch (\Throwable) {
            return ['total' => 0, 'enabled' => 0, 'byType' => []];
        }
    }
}
