@extends('dns-console')

@section('title', 'Consultas DNS · Hostino')

@section('dns-content')
    <h1>Consultas DNS</h1>
    <p>Volumen y tipos de consultas del dominio.</p>
    <nav class="dns-actions" aria-label="Período de consultas">
        @foreach ([1 => 'Hoy', 7 => '7 días', 30 => '30 días'] as $period => $label)
            <a class="{{ $period === $days ? 'button' : 'dns-secondary' }}" href="{{ route('dashboard.dns.analytics', $params + ['days' => $period]) }}" @if($period === $days) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($metrics === null)
        <p class="dns-notice" role="status">Las métricas no están disponibles. La zona necesita permisos de Analytics.</p>
    @else
        <section class="dashboard-panel">
            <h2>{{ number_format(data_get($metrics, 'total.0.count', 0)) }} consultas</h2>
            @if (! empty($metrics['types']))
                <div class="dns-table" role="region" aria-label="Consultas por tipo" tabindex="0">
                    <table>
                        <thead><tr><th scope="col">Tipo de consulta</th><th scope="col">Total</th></tr></thead>
                        <tbody>
                            @foreach ($metrics['types'] as $row)
                                <tr><td>{{ data_get($row, 'dimensions.queryType') }}</td><td>{{ number_format($row['count']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection
