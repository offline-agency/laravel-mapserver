<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Contracts;

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Data\ClassInfo;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Data\OutputFormat;

interface MapIntrospectorInterface
{
    #[\NoDiscard]
    public function info(): MapInfo;

    /**
     * @return array<string, string>
     */
    #[\NoDiscard]
    public function metadata(): array;

    /**
     * @return Collection<int, OutputFormat>
     */
    #[\NoDiscard]
    public function outputFormats(): Collection;

    /**
     * @return Collection<int, ClassInfo>
     */
    #[\NoDiscard]
    public function classes(string $layerName): Collection;
}
