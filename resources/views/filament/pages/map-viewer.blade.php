<x-filament-panels::page>
    <div class="space-y-6">
        <div>
            <h2 class="text-lg font-semibold">Connections</h2>
            <p class="text-sm text-gray-500">Configured MapServer connections.</p>
        </div>

        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200">
                <tr>
                    <th class="py-2">Name</th>
                    <th class="py-2">Map file</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($connections as $connection)
                    <tr class="border-b border-gray-100">
                        <td class="py-2 font-medium">{{ $connection['name'] }}</td>
                        <td class="py-2 font-mono text-xs">{{ $connection['mapfile'] ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($selectedConnection)
            <p class="text-sm text-gray-500">
                Default connection: <span class="font-mono">{{ $selectedConnection }}</span>
            </p>
        @endif
    </div>
</x-filament-panels::page>
