<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laravel MapServer</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: ui-sans-serif, system-ui, -apple-system, sans-serif; background: #f8fafc; color: #1e293b; line-height: 1.6; }
        .header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); color: #f1f5f9; padding: 3rem 1.5rem; text-align: center; }
        .header h1 { font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem; }
        .header p { color: #94a3b8; font-size: 1.05rem; max-width: 40rem; margin: 0 auto; }
        .badges { display: flex; gap: 0.5rem; justify-content: center; margin-top: 1.25rem; flex-wrap: wrap; }
        .badge { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.8rem; padding: 0.25rem 0.7rem; border-radius: 9999px; font-weight: 600; }
        .badge-green { background: #065f46; color: #6ee7b7; }
        .badge-red { background: #7f1d1d; color: #fca5a5; }
        .badge-blue { background: #1e3a5f; color: #93c5fd; }
        .badge-amber { background: #78350f; color: #fcd34d; }
        .container { max-width: 56rem; margin: 0 auto; padding: 2rem 1.5rem; }
        .card { background: #fff; border: 1px solid #e2e8f0; border-radius: 0.75rem; padding: 1.5rem; margin-bottom: 1.5rem; }
        .card h2 { font-size: 1.15rem; font-weight: 600; margin-bottom: 1rem; color: #0f172a; }
        .status-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1rem; }
        .status-item { padding: 0.75rem 1rem; background: #f8fafc; border-radius: 0.5rem; border: 1px solid #e2e8f0; }
        .status-label { font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 0.25rem; }
        .status-value { font-size: 0.95rem; font-weight: 500; }
        .dot { display: inline-block; width: 0.5rem; height: 0.5rem; border-radius: 50%; margin-right: 0.35rem; vertical-align: middle; }
        .dot-green { background: #22c55e; }
        .dot-red { background: #ef4444; }
        table { width: 100%; border-collapse: collapse; }
        thead th { text-align: left; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; padding: 0.5rem 0.75rem; border-bottom: 2px solid #e2e8f0; }
        tbody td { padding: 0.65rem 0.75rem; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        tbody tr:last-child td { border-bottom: none; }
        .method { display: inline-block; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 0.25rem; background: #dbeafe; color: #1d4ed8; }
        .uri { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 0.85rem; color: #7c3aed; }
        pre { background: #1e293b; color: #e2e8f0; padding: 1rem 1.25rem; border-radius: 0.5rem; overflow-x: auto; font-size: 0.85rem; line-height: 1.7; margin-bottom: 1rem; }
        pre code { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
        .code-label { font-size: 0.8rem; font-weight: 600; color: #64748b; margin-bottom: 0.35rem; }
        .links { display: flex; gap: 1rem; flex-wrap: wrap; }
        .links a { color: #2563eb; text-decoration: none; font-weight: 500; font-size: 0.9rem; }
        .links a:hover { text-decoration: underline; }
        .footer { text-align: center; padding: 2rem 1.5rem; color: #94a3b8; font-size: 0.8rem; }
        .map-list { list-style: none; display: flex; gap: 0.5rem; flex-wrap: wrap; }
        .map-list li { background: #f1f5f9; padding: 0.25rem 0.65rem; border-radius: 0.375rem; font-size: 0.85rem; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Laravel MapServer</h1>
        <p>{{ $packageDescription }}</p>
        <div class="badges">
            <span class="badge {{ $mapscriptLoaded ? 'badge-green' : 'badge-red' }}">
                <span class="dot {{ $mapscriptLoaded ? 'dot-green' : 'dot-red' }}"></span>
                MapScript {{ $mapscriptLoaded ? 'Loaded' : 'Not Loaded' }}
            </span>
            <span class="badge badge-blue">PHP {{ $phpVersion }}</span>
            @if($debug)
                <span class="badge badge-amber">Debug On</span>
            @endif
        </div>
    </div>

    <div class="container">
        <div class="card">
            <h2>System Status</h2>
            <div class="status-grid">
                <div class="status-item">
                    <div class="status-label">MapScript Extension</div>
                    <div class="status-value">
                        <span class="dot {{ $mapscriptLoaded ? 'dot-green' : 'dot-red' }}"></span>
                        {{ $mapscriptLoaded ? 'Loaded' : 'Not Loaded' }}
                    </div>
                </div>
                <div class="status-item">
                    <div class="status-label">Default Connection</div>
                    <div class="status-value">{{ $defaultConnection }}</div>
                </div>
                <div class="status-item">
                    <div class="status-label">Map Connections</div>
                    <div class="status-value">{{ count($maps) }}</div>
                </div>
                <div class="status-item">
                    <div class="status-label">Debug Mode</div>
                    <div class="status-value">{{ $debug ? 'Enabled' : 'Disabled' }}</div>
                </div>
            </div>

            @if(count($maps) > 0)
                <div style="margin-top: 1rem;">
                    <div class="status-label">Configured Maps</div>
                    <ul class="map-list">
                        @foreach($maps as $map)
                            <li>{{ $map }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        <div class="card">
            <h2>Available Endpoints</h2>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Method</th>
                        <th>URI</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($endpoints as $endpoint)
                        <tr>
                            <td><strong>{{ $endpoint['name'] }}</strong></td>
                            <td>
                                @foreach(explode(' / ', $endpoint['method']) as $method)
                                    <span class="method">{{ $method }}</span>
                                @endforeach
                            </td>
                            <td><span class="uri">{{ $endpoint['uri'] }}</span></td>
                            <td>{{ $endpoint['description'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2>Quick Start</h2>

            <div class="code-label">Render a map image</div>
<pre><code>use OfflineAgency\LaravelMapserver\Facades\MapServer;

$image = MapServer::renderer()-&gt;render();
return $image-&gt;toResponse();</code></pre>

            <div class="code-label">Embed map in HTML</div>
<pre><code>&lt;img src="/{{ $prefix }}/map" alt="Map" /&gt;</code></pre>

            <div class="code-label">WMS GetCapabilities</div>
<pre><code>GET /{{ $prefix }}/wms?SERVICE=WMS&amp;REQUEST=GetCapabilities</code></pre>

            <div class="code-label">Work with layers</div>
<pre><code>$layers = MapServer::layers()-&gt;all();

MapServer::layers()
    -&gt;enable('roads', 'buildings')
    -&gt;disable('boundaries');</code></pre>
        </div>

        <div class="card">
            <h2>Resources</h2>
            <div class="links">
                <a href="https://github.com/offline-agency/laravel-mapserver">GitHub</a>
                <a href="https://packagist.org/packages/offline-agency/laravel-mapserver">Packagist</a>
                <a href="https://mapserver.org/mapscript/php/index.html">MapScript Docs</a>
            </div>
        </div>
    </div>

    <div class="footer">
        {{ $packageName }} &middot; Developed by Offline &middot; Built with Laravel
    </div>
</body>
</html>
