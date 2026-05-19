@php($preview = $this->getPreview())
<x-filament-widgets::widget>
    <x-filament::section heading="Map preview">
        <dl class="space-y-2 text-sm">
            <div>
                <dt class="text-gray-500">Default connection</dt>
                <dd class="font-mono">{{ $preview['connection'] }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Map file</dt>
                <dd class="font-mono text-xs">{{ $preview['mapfile'] ?: '—' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">php_mapscript</dt>
                <dd>
                    @if ($preview['extension'])
                        <span class="text-green-600">loaded</span>
                    @else
                        <span class="text-yellow-600">not loaded</span>
                    @endif
                </dd>
            </div>
        </dl>
    </x-filament::section>
</x-filament-widgets::widget>
