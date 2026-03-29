<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Contracts;

interface MapFileLoaderInterface
{
    public function load(string $path): self;

    public function isLoaded(): bool;

    public function getMapFilePath(): ?string;
}
