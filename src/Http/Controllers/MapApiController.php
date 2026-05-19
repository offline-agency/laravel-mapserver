<?php

declare(strict_types=1);

namespace OfflineAgency\LaravelMapserver\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use OfflineAgency\LaravelMapserver\Exceptions\LayerNotFoundException;
use OfflineAgency\LaravelMapserver\Exceptions\MapServerException;
use OfflineAgency\LaravelMapserver\Http\Requests\RenderMapRequest;
use OfflineAgency\LaravelMapserver\Http\Requests\UpdateLayerRequest;
use OfflineAgency\LaravelMapserver\Http\Resources\LayerResource;
use OfflineAgency\LaravelMapserver\Http\Resources\MapResource;
use OfflineAgency\LaravelMapserver\MapServerManager;

final class MapApiController extends Controller
{
    public function index(MapServerManager $manager): JsonResponse
    {
        /** @var array<string, mixed> $maps */
        $maps = is_array(config('mapserver.maps')) ? config('mapserver.maps') : [];

        $connections = [];
        foreach (array_keys($maps) as $name) {
            /** @var array<string, mixed>|mixed $entry */
            $entry = $maps[$name] ?? [];
            $mapfile = is_array($entry) && is_string($entry['mapfile'] ?? null) ? $entry['mapfile'] : '';

            $connections[] = [
                'name' => $name,
                'mapfile' => $mapfile,
            ];
        }

        return new JsonResponse(['data' => $connections]);
    }

    public function show(string $connection, MapServerManager $manager): JsonResponse
    {
        try {
            $info = $manager->introspector($connection)->info();

            return MapResource::make($info)
                ->response()
                ->setStatusCode(200);
        } catch (MapServerException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
    }

    public function metadata(string $connection, MapServerManager $manager): JsonResponse
    {
        try {
            $metadata = $manager->introspector($connection)->metadata();

            return new JsonResponse(['data' => $metadata]);
        } catch (MapServerException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
    }

    public function layers(string $connection, MapServerManager $manager): JsonResponse
    {
        try {
            $layers = $manager->layers($connection)->all();

            return LayerResource::collection($layers->values())
                ->response()
                ->setStatusCode(200);
        } catch (MapServerException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
    }

    public function layer(string $connection, string $name, MapServerManager $manager): JsonResponse
    {
        try {
            $layer = $manager->layers($connection)->findOrFail($name);
            $classes = $manager->introspector($connection)->classes($name);

            $data = $layer->toArray();
            $data['classes'] = $classes->map(fn ($class) => $class->toArray())->values()->all();

            return new JsonResponse(['data' => $data]);
        } catch (LayerNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 404);
        } catch (MapServerException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
    }

    public function updateLayer(string $connection, string $name, UpdateLayerRequest $request, MapServerManager $manager): JsonResponse
    {
        try {
            $layerManager = $manager->layers($connection);

            $layerManager->findOrFail($name);

            if ($request->has('status')) {
                $status = $request->string('status')->toString();
                if ($status === 'on') {
                    $layerManager->enable($name);
                } else {
                    $layerManager->disable($name);
                }
            }

            if ($request->has('filter')) {
                $layerManager->setFilter($name, $request->string('filter')->toString());
            }

            if ($request->has('data')) {
                $layerManager->setData($name, $request->string('data')->toString());
            }

            $updated = $layerManager->findOrFail($name);

            return new JsonResponse(['data' => $updated->toArray()]);
        } catch (LayerNotFoundException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 404);
        } catch (MapServerException $e) {
            return new JsonResponse(['message' => $e->getMessage()], 500);
        }
    }

    public function render(string $connection, RenderMapRequest $request, MapServerManager $manager): Response
    {
        try {
            $renderer = $manager->renderer($connection);

            $layerNames = $request->layerNames();
            if ($layerNames !== []) {
                $manager->layers($connection)->enable(...$layerNames);
            }

            $width = $request->has('width') ? $request->integer('width') : null;
            $height = $request->has('height') ? $request->integer('height') : null;

            return $renderer->render(width: $width, height: $height)->toResponse();
        } catch (MapServerException $e) {
            return new Response(
                (string) json_encode(['message' => $e->getMessage()]),
                500,
                ['Content-Type' => 'application/json'],
            );
        }
    }

    public function renderLayer(string $connection, string $name, MapServerManager $manager): Response
    {
        try {
            return $manager->renderer($connection)->renderLayer($name)->toResponse();
        } catch (LayerNotFoundException $e) {
            return new Response(
                json_encode(['message' => $e->getMessage()]),
                404,
                ['Content-Type' => 'application/json'],
            );
        } catch (MapServerException $e) {
            return new Response(
                json_encode(['message' => $e->getMessage()]),
                500,
                ['Content-Type' => 'application/json'],
            );
        }
    }

    public function legend(string $connection, MapServerManager $manager): Response
    {
        try {
            return $manager->renderer($connection)->legend()->toResponse();
        } catch (MapServerException $e) {
            return new Response(
                json_encode(['message' => $e->getMessage()]),
                500,
                ['Content-Type' => 'application/json'],
            );
        }
    }
}
