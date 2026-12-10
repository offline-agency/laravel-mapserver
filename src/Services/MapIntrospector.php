<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use Illuminate\Support\Collection;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Data\BoundingBox;
use OfflineAgency\LaravelMapserver\Data\ClassInfo;
use OfflineAgency\LaravelMapserver\Data\MapInfo;
use OfflineAgency\LaravelMapserver\Data\OutputFormat;
use OfflineAgency\LaravelMapserver\Data\Projection;
use OfflineAgency\LaravelMapserver\Enums\ImageMode;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;
use OfflineAgency\LaravelMapserver\Enums\OutputFormatType;
use OfflineAgency\LaravelMapserver\Exceptions\IntrospectionException;
use OfflineAgency\LaravelMapserver\Exceptions\InvalidProjectionException;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;

final class MapIntrospector implements MapIntrospectorInterface
{
    public function __construct(
        private readonly MapFileLoader $loader,
    ) {}

    #[\NoDiscard]
    public function info(): MapInfo
    {
        try {
            $map = $this->loader->getMapObj();

            $projString = (string) $map->getProjection();
            $projection = null;
            if ($projString !== '') {
                try {
                    $projection = new Projection($projString);
                } catch (InvalidProjectionException) {
                    // Unknown projection format, leave as null
                }
            }

            return new MapInfo(
                name: (string) $map->name,
                width: (int) $map->width,
                height: (int) $map->height,
                extent: BoundingBox::fromMapScript($map->extent),
                projection: $projection,
                units: MapUnit::fromMapScript((int) $map->units),
                imageType: (string) $map->imagetype,
                layerCount: (int) $map->numlayers,
            );
        } catch (IntrospectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw IntrospectionException::fromMapScript($e->getMessage());
        }
    }

    /**
     * @return array<string, string>
     */
    #[\NoDiscard]
    public function metadata(): array
    {
        try {
            $map = $this->loader->getMapObj();
            $metadataObj = $map->web->metadata;

            return $this->iterateHashTable($metadataObj);
        } catch (\Throwable $e) {
            throw IntrospectionException::fromMapScript($e->getMessage());
        }
    }

    /**
     * @return Collection<int, OutputFormat>
     */
    #[\NoDiscard]
    public function outputFormats(): Collection
    {
        try {
            $map = $this->loader->getMapObj();
            $formats = [];
            $count = (int) $map->numoutputformats;

            for ($i = 0; $i < $count; $i++) {
                $format = MapObjects::outputFormat($map, $i);
                $name = (string) $format->name;
                $mimeType = (string) $format->mimetype;
                $extension = (string) $format->extension;
                $imageMode = (int) $format->imagemode;

                $type = OutputFormatType::tryFrom(strtolower($name));
                $mode = null;
                try {
                    $mode = ImageMode::fromMapScript($imageMode);
                } catch (\ValueError) {
                    // Unknown image mode, leave as null
                }

                if ($type !== null) {
                    $formats[] = new OutputFormat(
                        type: $type,
                        mimeType: $mimeType,
                        extension: $extension,
                        imageMode: $mode,
                    );
                }
            }

            return new Collection($formats);
        } catch (IntrospectionException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw IntrospectionException::fromMapScript($e->getMessage());
        }
    }

    /**
     * @return Collection<int, ClassInfo>
     */
    #[\NoDiscard]
    public function classes(string $layerName): Collection
    {
        try {
            $map = $this->loader->getMapObj();
            $layer = $map->getLayerByName($layerName);

            if ($layer === null || $layer === false) {
                throw LayerNotFoundException::forName(
                    $layerName,
                    $this->loader->getMapFilePath() ?? '[unknown]',
                );
            }

            $classes = [];
            $numClasses = (int) $layer->numclasses;

            for ($i = 0; $i < $numClasses; $i++) {
                $classObj = MapObjects::layerClass($layer, $i);
                $expression = (string) $classObj->getExpressionString();
                $minScale = (float) $classObj->minscaledenom;
                $maxScale = (float) $classObj->maxscaledenom;

                $classes[] = new ClassInfo(
                    name: (string) $classObj->name,
                    index: $i,
                    expression: $expression !== '' ? $expression : null,
                    minScaleDenom: $minScale > 0 ? $minScale : null,
                    maxScaleDenom: $maxScale > 0 ? $maxScale : null,
                );
            }

            return new Collection($classes);
        } catch (LayerNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw IntrospectionException::fromMapScript($e->getMessage());
        }
    }

    /**
     * @param  \hashTableObj  $hashTable
     * @return array<string, string>
     */
    private function iterateHashTable(object $hashTable): array
    {
        $result = [];
        $key = $hashTable->nextKey(null);

        while ($key !== null && $key !== false) {
            $result[(string) $key] = (string) $hashTable->get($key);
            $key = $hashTable->nextKey($key);
        }

        return $result;
    }
}
