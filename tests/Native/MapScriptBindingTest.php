<?php

declare(strict_types=1);

use OfflineAgency\LaravelMapserver\Enums\ConnectionType;
use OfflineAgency\LaravelMapserver\Enums\ImageMode;
use OfflineAgency\LaravelMapserver\Enums\LayerType;
use OfflineAgency\LaravelMapserver\Enums\MapUnit;
use OfflineAgency\LaravelMapserver\Enums\Status;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

/*
 * Checks stubs/mapscript.stub (what Larastan analyses against) and the enum
 * mappings against the MapScript extension loaded in this process, so a
 * binding upgrade that changes a signature or a constant fails here.
 */

/**
 * @return list<Node\Stmt\Class_|Node\Stmt\Function_>
 */
function mapscriptStubDeclarations(): array
{
    $code = (string) file_get_contents(dirname(__DIR__, 2).'/stubs/mapscript.stub');
    $ast = (new ParserFactory)->createForHostVersion()->parse($code) ?? [];

    /** @var list<Node\Stmt\Class_|Node\Stmt\Function_> */
    return (new NodeFinder)->find($ast, fn (Node $node): bool => $node instanceof Node\Stmt\Class_ || $node instanceof Node\Stmt\Function_);
}

function stubTypeName(?Node $type): ?string
{
    return match (true) {
        $type === null => null,
        $type instanceof Node\NullableType => '?'.stubTypeName($type->type),
        $type instanceof Node\Identifier, $type instanceof Node\Name => $type->toString(),
        default => throw new LogicException('Unsupported stub type '.$type::class),
    };
}

/**
 * Compares a stub signature with the extension's reflection.
 *
 * @return list<string>
 */
function signatureDifferences(string $label, Node\FunctionLike $stub, ReflectionFunctionAbstract $real): array
{
    $differences = [];
    $required = count(array_filter($stub->getParams(), fn (Node\Param $p): bool => $p->default === null));

    if ($required !== $real->getNumberOfRequiredParameters() || count($stub->getParams()) !== $real->getNumberOfParameters()) {
        $differences[] = sprintf('%s: stub has %d/%d (required/total) parameters, binding %d/%d', $label, $required, count($stub->getParams()), $real->getNumberOfRequiredParameters(), $real->getNumberOfParameters());
    }

    // Parameter types: the stub may be narrower than the binding (it then
    // rejects more at analysis time) but never wider.
    foreach ($real->getParameters() as $i => $realParam) {
        $stubParam = $stub->getParams()[$i] ?? null;
        if ($stubParam === null || ! $realParam->hasType()) {
            continue;
        }
        $stubType = stubTypeName($stubParam->type);
        $realType = (string) $realParam->getType();
        if ($stubType !== $realType && '?'.$stubType !== $realType) {
            $differences[] = sprintf('%s: parameter #%d is %s in the stub, %s in the binding', $label, $i + 1, $stubType ?? 'untyped', $realType);
        }
    }

    $stubReturn = stubTypeName($stub->getReturnType());
    $realReturn = $real->hasReturnType() ? (string) $real->getReturnType() : null;

    // The stub may only narrow "no declared type" to a concrete one.
    if ($realReturn !== null && $stubReturn !== $realReturn && $stubReturn !== ltrim($realReturn, '?').'|null') {
        $differences[] = sprintf('%s: stub returns %s, binding returns %s', $label, $stubReturn ?? 'nothing', $realReturn);
    }

    return $differences;
}

it('declares every stub class, method and function with the signature of the loaded binding', function () {
    $differences = [];
    $checked = 0;

    foreach (mapscriptStubDeclarations() as $declaration) {
        if ($declaration instanceof Node\Stmt\Function_) {
            $name = $declaration->name->toString();
            if (! function_exists($name)) {
                $differences[] = "function {$name}() is not provided by the binding";

                continue;
            }
            $differences = [...$differences, ...signatureDifferences("{$name}()", $declaration, new ReflectionFunction($name))];
            $checked++;

            continue;
        }

        $class = (string) $declaration->name?->toString();
        if (! class_exists($class)) {
            $differences[] = "class {$class} is not provided by the binding";

            continue;
        }

        foreach ($declaration->getMethods() as $method) {
            $name = $method->name->toString();
            if (! method_exists($class, $name)) {
                $differences[] = "{$class}::{$name}() is not provided by the binding";

                continue;
            }
            $differences = [...$differences, ...signatureDifferences("{$class}::{$name}()", $method, new ReflectionMethod($class, $name))];
            $checked++;
        }
    }

    expect($differences)->toBe([])
        ->and($checked)->toBeGreaterThan(20);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('declares stub constants with the values of the loaded binding', function () {
    $code = (string) file_get_contents(dirname(__DIR__, 2).'/stubs/mapscript.stub');
    $ast = (new ParserFactory)->createForHostVersion()->parse($code) ?? [];
    /** @var list<Node\Const_> $constants */
    $constants = (new NodeFinder)->findInstanceOf($ast, Node\Const_::class);

    expect($constants)->not->toBeEmpty();

    foreach ($constants as $const) {
        $name = $const->name->toString();
        expect(defined($name))->toBeTrue("{$name} is not defined by the binding");
        $value = $const->value;
        expect($value)->toBeInstanceOf(Node\Scalar\Int_::class)
            ->and(constant($name))->toBe($value instanceof Node\Scalar\Int_ ? $value->value : null, $name);
    }
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('declares stub property types that match the values the binding returns', function () {
    $map = new mapObj((string) realpath(__DIR__.'/../Fixtures/render.map'));
    $layer = $map->getLayer(0);
    $instances = [
        'mapObj' => $map,
        'layerObj' => $layer,
        'classObj' => $layer?->getClass(0),
        'rectObj' => $map->extent,
        'webObj' => $map->web,
        'outputFormatObj' => $map->outputformat,
        'OWSRequest' => new OWSRequest,
        'imageObj' => $map->draw(),
    ];

    $differences = [];
    $checked = 0;

    foreach (mapscriptStubDeclarations() as $declaration) {
        if (! $declaration instanceof Node\Stmt\Class_) {
            continue;
        }
        $class = (string) $declaration->name?->toString();

        foreach ($declaration->getProperties() as $property) {
            $instance = $instances[$class] ?? null;
            if ($instance === null) {
                $differences[] = "no fixture instance to check {$class} properties";

                break;
            }

            $type = (string) stubTypeName($property->type);
            foreach ($property->props as $prop) {
                $name = $prop->name->toString();
                $value = $instance->{$name};
                $actual = get_debug_type($value);
                $accepted = array_map(fn (string $t): string => ltrim($t, '?'), explode('|', $type));
                if (str_starts_with($type, '?')) {
                    $accepted[] = 'null';
                }
                if (! in_array($actual, $accepted, true)) {
                    $differences[] = "{$class}::\${$name}: stub declares {$type}, binding returned {$actual}";
                }
                $checked++;
            }
        }
    }

    expect($differences)->toBe([])
        ->and($checked)->toBeGreaterThan(20);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('maps every enum case to the MS_* constant of the loaded binding', function (string $enum, array $constants) {
    /** @var class-string<ConnectionType|MapUnit|LayerType|Status|ImageMode> $enum */
    foreach ($constants as $case => $constant) {
        expect(constant($enum.'::'.$case)->toMapScript())->toBe(constant($constant), "{$enum}::{$case} vs {$constant}")
            ->and($enum::fromMapScript(constant($constant)))->toBe(constant($enum.'::'.$case));
    }

    expect(count($constants))->toBe(count($enum::cases()));
})->with([
    'ConnectionType' => [ConnectionType::class, [
        'Local' => 'MS_SHAPEFILE', 'SDE' => 'MS_UNUSED_2', 'OGR' => 'MS_OGR', 'PostGIS' => 'MS_POSTGIS',
        'WMS' => 'MS_WMS', 'OracleSpatial' => 'MS_ORACLESPATIAL', 'WFS' => 'MS_WFS', 'Plugin' => 'MS_PLUGIN',
        'Union' => 'MS_UNION', 'Contour' => 'MS_CONTOUR', 'KernelDensity' => 'MS_KERNELDENSITY', 'FlatGeobuf' => 'MS_FLATGEOBUF',
    ]],
    'MapUnit' => [MapUnit::class, [
        'Inches' => 'MS_INCHES', 'Feet' => 'MS_FEET', 'Miles' => 'MS_MILES', 'Meters' => 'MS_METERS',
        'Kilometers' => 'MS_KILOMETERS', 'DD' => 'MS_DD', 'Pixels' => 'MS_PIXELS',
        'Percentages' => 'MS_PERCENTAGES', 'NauticalMiles' => 'MS_NAUTICALMILES',
    ]],
    'LayerType' => [LayerType::class, [
        'Point' => 'MS_LAYER_POINT', 'Line' => 'MS_LAYER_LINE', 'Polygon' => 'MS_LAYER_POLYGON',
        'Raster' => 'MS_LAYER_RASTER', 'Annotation' => 'MS_LAYER_ANNOTATION', 'Query' => 'MS_LAYER_QUERY',
        'Circle' => 'MS_LAYER_CIRCLE', 'TileIndex' => 'MS_LAYER_TILEINDEX', 'Chart' => 'MS_LAYER_CHART',
    ]],
    'Status' => [Status::class, ['On' => 'MS_ON', 'Off' => 'MS_OFF', 'Default' => 'MS_DEFAULT']],
    'ImageMode' => [ImageMode::class, [
        'PC256' => 'MS_IMAGEMODE_PC256', 'RGB' => 'MS_IMAGEMODE_RGB', 'RGBA' => 'MS_IMAGEMODE_RGBA',
        'Int16' => 'MS_IMAGEMODE_INT16', 'Float32' => 'MS_IMAGEMODE_FLOAT32', 'Byte' => 'MS_IMAGEMODE_BYTE',
        'Feature' => 'MS_IMAGEMODE_FEATURE',
    ]],
])->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');

it('reads inline and tiled shapefile layers as Local', function () {
    expect(ConnectionType::fromMapScript(MS_INLINE))->toBe(ConnectionType::Local)
        ->and(ConnectionType::fromMapScript(MS_TILED_SHAPEFILE))->toBe(ConnectionType::Local);
})->skip(fn () => ! extension_loaded('mapscript'), 'MapScript extension not loaded');
