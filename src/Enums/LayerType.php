<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Enums;

enum LayerType: string
{
    case Point = 'point';
    case Line = 'line';
    case Polygon = 'polygon';
    case Raster = 'raster';
    case Annotation = 'annotation';
    case Query = 'query';
    case Circle = 'circle';
    case TileIndex = 'tileindex';
    case Chart = 'chart';

    #[\NoDiscard]
    public function toMapScript(): int
    {
        return match ($this) {
            self::Point => 0,
            self::Line => 1,
            self::Polygon => 2,
            self::Raster => 3,
            self::Annotation => 4,
            self::Query => 5,
            self::Circle => 6,
            self::TileIndex => 7,
            self::Chart => 8,
        };
    }

    public static function fromMapScript(int $value): self
    {
        return match ($value) {
            0 => self::Point,
            1 => self::Line,
            2 => self::Polygon,
            3 => self::Raster,
            4 => self::Annotation,
            5 => self::Query,
            6 => self::Circle,
            7 => self::TileIndex,
            8 => self::Chart,
            default => throw new \ValueError("Unknown MapScript layer type: {$value}"),
        };
    }
}
