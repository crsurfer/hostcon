@extends('layout')

@section('title', 'Estado del sistema · Hostino')

@section('content')
    <div class="storefront">
        <h1>Estado del sistema</h1>
        <p>Comprobaciones de lectura cada cinco minutos. Las operaciones de escritura se enumeran sin ejecutarlas.</p>
        <div class="dns-toolbar">
            <p>{{ $report ? 'Última comprobación: '.$report['checked_at'] : 'Todavía no hay comprobaciones.' }}</p>
            <form method="POST" action="{{ route('admin.health.refresh') }}">@csrf<button class="button" type="submit">Comprobar ahora</button></form>
        </div>
        <div class="dns-table" role="region" aria-label="Estado de servicios" tabindex="0">
            <table>
                <caption>Servicios y operaciones de lectura</caption>
                <thead><tr><th scope="col">Comprobación</th><th scope="col">Resultado</th></tr></thead>
                <tbody>
                    @foreach ([
                        'database' => 'Base de datos', 'stripe' => 'API de Stripe', 'registrar' => 'Registrar Sandbox',
                        'zones' => 'Listado de zonas', 'records' => 'Registros DNS', 'nameservers' => 'Nameservers y detalles',
                        'dnssec' => 'DNSSEC', 'dns_settings' => 'Ajustes de zona', 'dns_export' => 'Exportación BIND', 'dns_analytics' => 'Consultas DNS',
                    ] as $key => $label)
                        <tr><th scope="row">{{ $label }}</th><td>{{ match($report['probes'][$key] ?? null) {
                            'ok' => 'Operativo', 'limited' => 'Permiso insuficiente', 'error' => 'Error',
                            'unconfigured' => 'Sin conexión o zona habilitada', default => 'Aún sin comprobar',
                        } }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="dns-table" role="region" aria-label="Inventario de rutas" tabindex="0">
            <table>
                <caption>Rutas registradas</caption>
                <thead><tr><th scope="col">Métodos</th><th scope="col">Ruta</th><th scope="col">Nombre</th><th scope="col">Comprobación</th></tr></thead>
                <tbody>
                    @foreach ($routes as $route)
                        @php($path = '/'.ltrim($route->uri(), '/'))
                        <tr><td>{{ implode(', ', array_diff($route->methods(), ['HEAD'])) }}</td><td><code>{{ $path }}</code></td><td>{{ $route->getName() ?? '—' }}</td>
                            <td>{{ match(in_array('GET', $route->methods(), true) ? ($report['pages'][$path] ?? null) : null) {
                                'ok' => 'Respuesta esperada', 'error', 'limited' => 'Respuesta inesperada', default => 'Registrada',
                            } }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
