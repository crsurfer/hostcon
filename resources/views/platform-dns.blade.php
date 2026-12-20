@extends('console-layout')
@section('title','DNS de hostino.co · Hostino')
@section('content')
    <h1>{{ $section === 'platform' ? 'Registros DNS' : 'Nameservers y ajustes' }}</h1>
    <p>hostino.co · Zona de la plataforma · Solo lectura</p>
    <nav class="switch">
        <a href="{{ route('dashboard.account','platform') }}">Registros</a>
        <a href="{{ route('dashboard.account','nameservers') }}">Nameservers y DNSSEC</a>
    </nav>
    @isset($warning)<p class="dns-notice" role="alert">{{ $warning }}</p>@endisset
    @isset($listing)
        <input type="search" data-filter placeholder="Buscar en esta página" aria-label="Buscar registros DNS">
        <div class="dns-table">
            <table>
                <caption>{{ $listing['result_info']['total_count'] ?? count($listing['result']) }} en total</caption>
                <thead><tr><th>Nombre</th><th>Tipo</th><th>Valor</th><th>Proxy</th><th>TTL</th></tr></thead>
                <tbody>
                    @foreach($listing['result'] as $record)
                        @php($tunnel = str_ends_with($record['content'] ?? '', '.cfargotunnel.com'))
                        <tr data-row><td>{{ $record['name'] }}</td><td>{{ $tunnel ? 'Túnel' : $record['type'] }}</td>
                            <td>{{ $tunnel ? 'Hostino' : ($record['content'] ?? '—') }}</td>
                            <td>{{ ($record['proxied'] ?? false) ? 'Con proxy' : 'Solo DNS' }}</td><td>{{ ($record['ttl'] ?? 1) === 1 ? 'Auto' : $record['ttl'].' s' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p data-empty hidden>Sin registros para mostrar.</p>
        @if(request()->integer('page') > 1)<a href="{{ request()->fullUrlWithQuery(['page'=>request()->integer('page')-1]) }}">Anterior</a>@endif
        @if(request()->integer('page',1) < ($listing['result_info']['total_pages'] ?? 1))<a href="{{ request()->fullUrlWithQuery(['page'=>request()->integer('page',1)+1]) }}">Siguiente</a>@endif
    @endisset
    @if($section === 'nameservers' && isset($zone))
        @include('nameservers')
        <div class="dm-row"><strong>DNSSEC</strong>{{ $dnssec['status'] ?? 'Sin datos' }}</div>
        <div class="dm-row"><strong>Estado de la zona</strong>{{ $zone['status'] ?? 'Sin datos' }}</div>
    @endif
@endsection
