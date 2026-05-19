<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum OgcService: string
{
    case Wms = 'WMS';
    case Wfs = 'WFS';

    public function label(): string
    {
        return match ($this) {
            self::Wms => 'Web Map Service',
            self::Wfs => 'Web Feature Service',
        };
    }
}
