<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Contracts;

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;

interface LayerManagerInterface
{
    /**
     * @return Collection<int, LayerInfo>
     */
    public function all(): Collection;

    public function find(string $name): ?LayerInfo;

    public function findOrFail(string $name): LayerInfo;

    public function enable(string ...$names): self;

    public function disable(string ...$names): self;

    public function toggle(string $name): self;

    public function setFilter(string $layerName, string $expression): self;

    public function setData(string $layerName, string $data): self;

    public function count(): int;
}
