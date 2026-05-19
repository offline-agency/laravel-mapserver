<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Services;

use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Events\MapFileLoaded;
use OfflineAgency\LaravelMapserver\Exceptions\ExtensionNotLoadedException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileInvalidException;
use OfflineAgency\LaravelMapserver\Exceptions\MapFileNotFoundException;

final class MapFileLoader implements MapFileLoaderInterface
{
    /** @var \mapObj|null */
    private ?object $mapObj = null;

    private ?string $mapFilePath = null;

    public function __construct()
    {
        if (! extension_loaded('mapscript')) {
            throw ExtensionNotLoadedException::create();
        }
    }

    public function load(string $path): self
    {
        if (! is_file($path)) {
            throw MapFileNotFoundException::forPath($path);
        }

        try {
            /** @var \mapObj $map */
            $map = new \mapObj($path); // @phpstan-ignore-line
            $this->mapObj = $map;
            $this->mapFilePath = $path;
        } catch (\Throwable $e) {
            throw MapFileInvalidException::forPath($path, $e->getMessage());
        }

        MapFileLoaded::dispatch($path);

        return $this;
    }

    public function isLoaded(): bool
    {
        return $this->mapObj !== null;
    }

    public function getMapFilePath(): ?string
    {
        return $this->mapFilePath;
    }

    /**
     * @internal Only used by sibling services within this package.
     *
     * @return \mapObj
     */
    public function getMapObj(): object
    {
        if ($this->mapObj === null) {
            throw new \LogicException('No map file has been loaded. Call load() first.');
        }

        return $this->mapObj;
    }

    /**
     * Apply configuration overrides to the loaded map object.
     *
     * @param  array{font_set?: string, symbol_set?: string, proj_path?: string, debug?: bool, temp_path?: string}  $config
     */
    public function applyConfig(array $config): self
    {
        if ($this->mapObj === null) {
            return $this;
        }

        if (! empty($config['font_set']) && is_file($config['font_set'])) {
            $this->mapObj->setFontSet($config['font_set']); // @phpstan-ignore-line
        }

        if (! empty($config['symbol_set']) && is_file($config['symbol_set'])) {
            $this->mapObj->setSymbolSet($config['symbol_set']); // @phpstan-ignore-line
        }

        if (! empty($config['proj_path']) && is_dir($config['proj_path'])) {
            putenv("PROJ_LIB={$config['proj_path']}");
        }

        if (! empty($config['debug'])) {
            $this->mapObj->debug = 5; // @phpstan-ignore-line (MS_DEBUGLEVEL_VVV)
            $errorFile = ($config['temp_path'] ?? sys_get_temp_dir()).'/mapserver_errors.log';
            putenv("MS_ERRORFILE={$errorFile}");
        }

        return $this;
    }
}
