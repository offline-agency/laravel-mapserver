<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Container\Container;
use OfflineAgency\LaravelMapserver\Contracts\LayerManagerInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapFileLoaderInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapIntrospectorInterface;
use OfflineAgency\LaravelMapserver\Contracts\MapRendererInterface;
use OfflineAgency\LaravelMapserver\Services\LayerManager;
use OfflineAgency\LaravelMapserver\Services\MapFileLoader;
use OfflineAgency\LaravelMapserver\Services\MapIntrospector;
use OfflineAgency\LaravelMapserver\Services\MapRenderer;
use OfflineAgency\LaravelMapserver\Services\MapScriptExtension;

final class MapServerManager
{
    /**
     * @var array<string, array{loader: MapFileLoader, renderer: MapRenderer, layers: LayerManager, introspector: MapIntrospector}>
     */
    private array $connections = [];

    private ?string $currentConnection = null;

    public function __construct(
        private readonly Container $container,
    ) {}

    public function connection(?string $name = null): self
    {
        $name ??= $this->getDefaultConnection();

        if (! isset($this->connections[$name])) {
            $this->connections[$name] = $this->createConnection($name);
        }

        $this->currentConnection = $name;

        return $this;
    }

    #[\NoDiscard]
    public function getDefaultConnection(): string
    {
        /** @var Repository $config */
        $config = $this->container->make('config');

        return is_string($config->get('mapserver.default')) ? $config->get('mapserver.default') : 'main';
    }

    #[\NoDiscard]
    public function renderer(?string $connection = null): MapRendererInterface
    {
        return $this->resolveConnection($connection)['renderer'];
    }

    #[\NoDiscard]
    public function layers(?string $connection = null): LayerManagerInterface
    {
        return $this->resolveConnection($connection)['layers'];
    }

    #[\NoDiscard]
    public function loader(?string $connection = null): MapFileLoaderInterface
    {
        return $this->resolveConnection($connection)['loader'];
    }

    #[\NoDiscard]
    public function introspector(?string $connection = null): MapIntrospectorInterface
    {
        return $this->resolveConnection($connection)['introspector'];
    }

    /**
     * @return array{loader: MapFileLoader, renderer: MapRenderer, layers: LayerManager, introspector: MapIntrospector}
     */
    private function resolveConnection(?string $name = null): array
    {
        $name ??= $this->currentConnection ?? $this->getDefaultConnection();

        if (! isset($this->connections[$name])) {
            $this->connections[$name] = $this->createConnection($name);
        }

        return $this->connections[$name];
    }

    /**
     * @return array{loader: MapFileLoader, renderer: MapRenderer, layers: LayerManager, introspector: MapIntrospector}
     */
    private function createConnection(string $name): array
    {
        $config = $this->getConfig($name);
        $mapfile = is_string($config['mapfile'] ?? null) ? $config['mapfile'] : '';

        $loader = new MapFileLoader($this->container->make(MapScriptExtension::class));

        if ($mapfile !== '') {
            $loader->load($mapfile);

            /** @var Repository $appConfig */
            $appConfig = $this->container->make('config');
            $fontSet = is_string($appConfig->get('mapserver.paths.fonts')) ? $appConfig->get('mapserver.paths.fonts') : '';
            $symbolSet = is_string($appConfig->get('mapserver.paths.symbols')) ? $appConfig->get('mapserver.paths.symbols') : '';
            $projPath = is_string($appConfig->get('mapserver.paths.projections')) ? $appConfig->get('mapserver.paths.projections') : '';
            $tempPath = is_string($appConfig->get('mapserver.paths.temp')) ? $appConfig->get('mapserver.paths.temp') : '';
            $debug = (bool) $appConfig->get('mapserver.debug', false);

            $loader->applyConfig([
                'font_set' => $fontSet,
                'symbol_set' => $symbolSet,
                'proj_path' => $projPath,
                'debug' => $debug,
                'temp_path' => $tempPath,
            ]);
        }

        $cacheEnabled = (bool) ($config['cache'] ?? false);
        $cacheTtl = is_numeric($config['cache_ttl'] ?? null) ? (int) $config['cache_ttl'] : 3600;

        $renderer = new MapRenderer($loader, $cacheEnabled, $cacheTtl);
        $layers = new LayerManager($loader);
        $introspector = new MapIntrospector($loader);

        return [
            'loader' => $loader,
            'renderer' => $renderer,
            'layers' => $layers,
            'introspector' => $introspector,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getConfig(string $name): array
    {
        /** @var Repository $appConfig */
        $appConfig = $this->container->make('config');
        $config = $appConfig->get("mapserver.maps.{$name}");

        if (! is_array($config)) {
            return [];
        }

        /** @var array<string, mixed> */
        return $config;
    }
}
