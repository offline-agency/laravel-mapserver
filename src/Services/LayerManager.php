<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\LayerInfo;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\Status;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;

final class LayerManager implements LayerManagerInterface
{
    public function __construct(
        private readonly MapFileLoader $loader,
    ) {}

    /**
     * @return Collection<int, LayerInfo>
     */
    public function all(): Collection
    {
        $map = $this->loader->getMapObj();
        $layers = [];
        $numLayers = (int) $map->numlayers; // @phpstan-ignore-line

        for ($i = 0; $i < $numLayers; $i++) {
            $layer = $map->getLayer($i); // @phpstan-ignore-line
            $layers[] = $this->buildLayerInfo($layer, $i);
        }

        return new Collection($layers);
    }

    public function find(string $name): ?LayerInfo
    {
        $map = $this->loader->getMapObj();
        $numLayers = (int) $map->numlayers; // @phpstan-ignore-line

        for ($i = 0; $i < $numLayers; $i++) {
            $layer = $map->getLayer($i); // @phpstan-ignore-line
            if ((string) $layer->name === $name) { // @phpstan-ignore-line
                return $this->buildLayerInfo($layer, $i);
            }
        }

        return null;
    }

    public function findOrFail(string $name): LayerInfo
    {
        $info = $this->find($name);

        if ($info === null) {
            throw LayerNotFoundException::forName(
                $name,
                $this->loader->getMapFilePath() ?? '[unknown]',
            );
        }

        return $info;
    }

    public function enable(string ...$names): self
    {
        foreach ($names as $name) {
            $this->getLayerObj($name)->set('status', 1); // @phpstan-ignore-line
        }

        return $this;
    }

    public function disable(string ...$names): self
    {
        foreach ($names as $name) {
            $this->getLayerObj($name)->set('status', 0); // @phpstan-ignore-line
        }

        return $this;
    }

    public function toggle(string $name): self
    {
        $layer = $this->getLayerObj($name);
        $currentStatus = (int) $layer->status; // @phpstan-ignore-line
        $layer->set('status', $currentStatus === 1 ? 0 : 1); // @phpstan-ignore-line

        return $this;
    }

    public function setFilter(string $layerName, string $expression): self
    {
        $this->getLayerObj($layerName)->setFilter($expression); // @phpstan-ignore-line

        return $this;
    }

    public function setData(string $layerName, string $data): self
    {
        $this->getLayerObj($layerName)->set('data', $data); // @phpstan-ignore-line

        return $this;
    }

    public function count(): int
    {
        return (int) $this->loader->getMapObj()->numlayers; // @phpstan-ignore-line
    }

    /**
     * @return \layerObj
     */
    private function getLayerObj(string $name): object
    {
        $map = $this->loader->getMapObj();
        $numLayers = (int) $map->numlayers; // @phpstan-ignore-line

        for ($i = 0; $i < $numLayers; $i++) {
            $layer = $map->getLayer($i); // @phpstan-ignore-line
            if ((string) $layer->name === $name) { // @phpstan-ignore-line
                return $layer;
            }
        }

        throw LayerNotFoundException::forName(
            $name,
            $this->loader->getMapFilePath() ?? '[unknown]',
        );
    }

    /**
     * @param  \layerObj  $layer
     */
    private function buildLayerInfo(object $layer, int $index): LayerInfo
    {
        $extent = $layer->extent; // @phpstan-ignore-line
        $bbox = null;
        if ($extent !== null) {
            $minx = (float) $extent->minx; // @phpstan-ignore-line
            $maxx = (float) $extent->maxx; // @phpstan-ignore-line
            if ($minx !== 0.0 || $maxx !== 0.0) {
                $bbox = BoundingBox::fromMapScript($extent);
            }
        }

        $projString = (string) $layer->getProjection(); // @phpstan-ignore-line
        $projection = $projString !== '' ? new Projection($projString) : null;

        $connectionType = null;
        $connType = $layer->connectiontype; // @phpstan-ignore-line
        if ($connType !== null) {
            try {
                $connectionType = ConnectionType::fromMapScript((int) $connType);
            } catch (\ValueError) {
                // Unknown connection type, leave as null
            }
        }

        $connection = (string) ($layer->connection ?? ''); // @phpstan-ignore-line
        $data = (string) ($layer->data ?? ''); // @phpstan-ignore-line

        return new LayerInfo(
            name: (string) $layer->name, // @phpstan-ignore-line
            type: LayerType::fromMapScript((int) $layer->type), // @phpstan-ignore-line
            status: Status::fromMapScript((int) $layer->status), // @phpstan-ignore-line
            index: $index,
            connectionType: $connectionType,
            connection: $connection !== '' ? $connection : null,
            data: $data !== '' ? $data : null,
            extent: $bbox,
            projection: $projection,
        );
    }
}
