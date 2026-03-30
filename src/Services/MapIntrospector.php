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

            $projString = (string) $map->getProjection(); // @phpstan-ignore-line
            $projection = null;
            if ($projString !== '') {
                try {
                    $projection = new Projection($projString);
                } catch (InvalidProjectionException) {
                    // Unknown projection format, leave as null
                }
            }

            return new MapInfo(
                name: (string) $map->name, // @phpstan-ignore-line
                width: (int) $map->width, // @phpstan-ignore-line
                height: (int) $map->height, // @phpstan-ignore-line
                extent: BoundingBox::fromMapScript($map->extent), // @phpstan-ignore-line
                projection: $projection,
                units: MapUnit::fromMapScript((int) $map->units), // @phpstan-ignore-line
                imageType: (string) $map->imagetype, // @phpstan-ignore-line
                layerCount: (int) $map->numlayers, // @phpstan-ignore-line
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
            $metadataObj = $map->web->metadata; // @phpstan-ignore-line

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
            $count = (int) $map->numoutputformats; // @phpstan-ignore-line

            for ($i = 0; $i < $count; $i++) {
                $format = $map->getOutputFormat($i); // @phpstan-ignore-line
                $name = (string) $format->name; // @phpstan-ignore-line
                $mimeType = (string) $format->mimetype; // @phpstan-ignore-line
                $extension = (string) $format->extension; // @phpstan-ignore-line
                $imageMode = (int) $format->imagemode; // @phpstan-ignore-line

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
            $layer = $map->getLayerByName($layerName); // @phpstan-ignore-line

            if ($layer === null || $layer === false) {
                throw LayerNotFoundException::forName(
                    $layerName,
                    $this->loader->getMapFilePath() ?? '[unknown]',
                );
            }

            $classes = [];
            $numClasses = (int) $layer->numclasses; // @phpstan-ignore-line

            for ($i = 0; $i < $numClasses; $i++) {
                $classObj = $layer->getClass($i); // @phpstan-ignore-line
                $expression = (string) $classObj->getExpressionString(); // @phpstan-ignore-line
                $minScale = (float) $classObj->minscaledenom; // @phpstan-ignore-line
                $maxScale = (float) $classObj->maxscaledenom; // @phpstan-ignore-line

                $classes[] = new ClassInfo(
                    name: (string) $classObj->name, // @phpstan-ignore-line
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
        $key = $hashTable->nextKey(null); // @phpstan-ignore-line

        while ($key !== null && $key !== false) {
            $result[(string) $key] = (string) $hashTable->get($key); // @phpstan-ignore-line
            $key = $hashTable->nextKey($key); // @phpstan-ignore-line
        }

        return $result;
    }
}
