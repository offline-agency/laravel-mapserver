<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum ConnectionType: string
{
    case Local = 'local';
    case OGR = 'ogr';
    case PostGIS = 'postgis';
    case WMS = 'wms';
    case WFS = 'wfs';
    case SDE = 'sde';
    case OracleSpatial = 'oraclespatial';
    case Plugin = 'plugin';
    case Union = 'union';
    case Contour = 'contour';
    case KernelDensity = 'kerneldensity';
    case FlatGeobuf = 'flatgeobuf';

    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::Local => 0,
            self::SDE => 1,
            self::OGR => 2,
            self::WMS => 3,
            self::OracleSpatial => 4,
            self::WFS => 5,
            self::PostGIS => 6,
            self::Plugin => 7,
            self::Union => 8,
            self::Contour => 9,
            self::KernelDensity => 10,
            self::FlatGeobuf => 11,
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            0 => self::Local,
            1 => self::SDE,
            2 => self::OGR,
            3 => self::WMS,
            4 => self::OracleSpatial,
            5 => self::WFS,
            6 => self::PostGIS,
            7 => self::Plugin,
            8 => self::Union,
            9 => self::Contour,
            10 => self::KernelDensity,
            11 => self::FlatGeobuf,
            default => throw new \ValueError("Unknown MapScript connection type: {$value}"),
        };
    }
}
