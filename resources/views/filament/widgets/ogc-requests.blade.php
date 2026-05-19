@php($endpoints = $this->getEndpoints())
<x-filament-widgets::widget>
    <x-filament::section heading="OGC endpoints">
        @if ($endpoints['enabled'])
            <p class="text-sm text-green-600">OGC routing is enabled.</p>
            <dl class="mt-3 space-y-2 text-sm">
                <div>
                    <dt class="text-gray-500">WMS</dt>
                    <dd class="font-mono">{{ $endpoints['wms'] }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">WFS</dt>
                    <dd class="font-mono">{{ $endpoints['wfs'] }}</dd>
                </div>
            </dl>
        @else
            <p class="text-sm text-yellow-600">OGC routing is disabled. Set <code>MAPSERVER_OGC_ENABLED=true</code> to enable it.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
