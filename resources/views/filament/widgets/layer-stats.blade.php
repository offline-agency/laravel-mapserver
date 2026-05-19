@php($stats = $this->getStats())
<x-filament-widgets::widget>
    <x-filament::section heading="Layer statistics">
        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-gray-500">Total layers</dt>
                <dd class="text-2xl font-semibold">{{ $stats['total'] }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Enabled</dt>
                <dd class="text-2xl font-semibold">{{ $stats['enabled'] }}</dd>
            </div>
        </dl>

        @if (! empty($stats['byType']))
            <div class="mt-4">
                <h4 class="text-sm font-medium text-gray-700">By type</h4>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach ($stats['byType'] as $type => $count)
                        <li class="flex justify-between">
                            <span class="font-mono">{{ $type }}</span>
                            <span class="text-gray-500">{{ $count }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
