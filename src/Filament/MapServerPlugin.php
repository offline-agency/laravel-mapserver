<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use OfflineAgency\LaravelMapserver\Filament\Pages\MapViewer;
use OfflineAgency\LaravelMapserver\Filament\Widgets\LayerStatsWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\MapPreviewWidget;
use OfflineAgency\LaravelMapserver\Filament\Widgets\OgcRequestsWidget;

final class MapServerPlugin implements Plugin
{
    public function getId(): string
    {
        return 'mapserver';
    }

    public static function make(): self
    {
        return new self;
    }

    public function register(Panel $panel): void
    {
        $panel
            ->pages([
                MapViewer::class,
            ])
            ->widgets([
                MapPreviewWidget::class,
                LayerStatsWidget::class,
                OgcRequestsWidget::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
