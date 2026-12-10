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

    /**
     * The MapServer MS_CONNECTION_TYPE value (mapserver.h, MapServer 8).
     *
     * SDE support was removed from MapServer; its former slot (3, now
     * MS_UNUSED_2) is kept so the case still round-trips.
     */
    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::Local => 1,          // MS_SHAPEFILE (CONNECTIONTYPE LOCAL)
            self::SDE => 3,            // MS_UNUSED_2, formerly MS_SDE
            self::OGR => 4,            // MS_OGR
            self::PostGIS => 6,        // MS_POSTGIS
            self::WMS => 7,            // MS_WMS
            self::OracleSpatial => 8,  // MS_ORACLESPATIAL
            self::WFS => 9,            // MS_WFS
            self::Plugin => 13,        // MS_PLUGIN
            self::Union => 14,         // MS_UNION
            self::Contour => 16,       // MS_CONTOUR
            self::KernelDensity => 17, // MS_KERNELDENSITY
            self::FlatGeobuf => 19,    // MS_FLATGEOBUF
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            0, 1, 2 => self::Local,    // MS_INLINE, MS_SHAPEFILE, MS_TILED_SHAPEFILE
            3 => self::SDE,
            4 => self::OGR,
            6 => self::PostGIS,
            7 => self::WMS,
            8 => self::OracleSpatial,
            9 => self::WFS,
            13 => self::Plugin,
            14 => self::Union,
            16 => self::Contour,
            17 => self::KernelDensity,
            19 => self::FlatGeobuf,
            default => throw new \ValueError("Unknown MapScript connection type: {$value}"),
        };
    }
}
