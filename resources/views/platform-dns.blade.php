@extends('console-layout')
@section('title',__('DNS de hostino.co · Hostino'))
@section('content')
    <h1>{{ $section === 'platform' ? __('Registros DNS') : __('Nameservers y ajustes') }}</h1>
    <p>{{ __('hostino.co · Zona de la plataforma · Solo lectura') }}</p>
    <nav class="switch">
        <a href="{{ route('dashboard.account','platform') }}">{{ __('Registros') }}</a>
        <a href="{{ route('dashboard.account','nameservers') }}">{{ __('Nameservers y DNSSEC') }}</a>
    </nav>
    @isset($warning)<p class="dns-notice" role="alert">{{ __($warning) }}</p>@endisset
    @isset($listing)
        <input type="search" data-filter placeholder="{{ __('Buscar en esta página') }}" aria-label="{{ __('Buscar registros DNS') }}">
        <div class="dns-table">
            <table>
                <caption>{{ $listing['result_info']['total_count'] ?? count($listing['result']) }} {{ __('en total') }}</caption>
                <thead><tr><th>{{ __('Nombre') }}</th><th>{{ __('Tipo') }}</th><th>{{ __('Valor') }}</th><th>Proxy</th><th>TTL</th></tr></thead>
                <tbody>
                    @foreach($listing['result'] as $record)
                        @php($tunnel = str_ends_with($record['content'] ?? '', '.cfargotunnel.com'))
                        <tr data-row><td>{{ $record['name'] }}</td><td>{{ $tunnel ? __('Túnel') : $record['type'] }}</td>
                            <td>{{ $tunnel ? 'Hostino' : ($record['content'] ?? '—') }}</td>
                            <td>{{ ($record['proxied'] ?? false) ? __('Con proxy') : __('Solo DNS') }}</td><td>{{ ($record['ttl'] ?? 1) === 1 ? 'Auto' : $record['ttl'].' s' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p data-empty hidden>{{ __('Sin registros para mostrar.') }}</p>
        @if(request()->integer('page') > 1)<a href="{{ request()->fullUrlWithQuery(['page'=>request()->integer('page')-1]) }}">{{ __('Anterior') }}</a>@endif
        @if(request()->integer('page',1) < ($listing['result_info']['total_pages'] ?? 1))<a href="{{ request()->fullUrlWithQuery(['page'=>request()->integer('page',1)+1]) }}">{{ __('Siguiente') }}</a>@endif
    @endisset
    @if($section === 'nameservers' && isset($zone))
        @include('nameservers')
        <div class="dm-row"><strong>DNSSEC</strong>{{ $dnssec['status'] ?? __('Sin datos') }}</div>
        <div class="dm-row"><strong>{{ __('Estado de la zona') }}</strong>{{ $zone['status'] ?? __('Sin datos') }}</div>
    @endif
@endsection
