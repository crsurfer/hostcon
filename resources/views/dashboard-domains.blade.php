@extends('console-layout')

@section('title', __('Dominios · Hostino'))

@section('content')
    <div class="dashboard">

        <h1>{{ __('Dominios') }}</h1>
        @if (! $site && auth()->check())
            @include('domain-list')
            <div class="actions">
                <a class="button" href="{{ route('storefront.search') }}">{{ __('Buscar dominio') }}</a>
                <a class="text-link" href="{{ route('dashboard') }}">{{ __('Volver a mi cuenta') }}</a>
            </div>
            <a class="text-link" href="{{ route('dashboard.account','migration') }}">{{ __('Migrar dominio') }}</a>
        @elseif (! $site)
            <p>{{ __('Entrá a tu cuenta para ver los dominios de tu sitio.') }}</p>
            <a class="button" href="{{ route('dashboard') }}">{{ __('Mi cuenta') }}</a>
        @else
            <div class="dashboard-panel">
                <h2>{{ __('Dirección incluida') }}</h2>
                <p>{{ $site->hostname }}</p>
            </div>
            <div class="dashboard-panel">
                <h2>{{ __('Dominio propio') }}</h2>
                @if (! $site->hasPaidHosting())
                    <p>{{ __('La gestión de DNS requiere una suscripción activa.') }}</p>
                    <a class="button" href="{{ route('hosting.show') }}">{{ __('Ver mi hosting') }}</a>
                @elseif ($site->managed_domain)
                    <p>{{ $site->managed_domain }}</p>
                    <a class="button" href="{{ route('dashboard.dns.index') }}">{{ __('Gestionar registros DNS') }}</a>
                @else
                    <p>{{ __('Todavía no hay un dominio con DNS administrado en esta cuenta.') }}</p>
                    <a class="text-link" href="{{ route('help') }}#dominios">{{ __('Ayuda con dominios') }}</a>
                @endif
            </div>
        @endif
    </div>
@endsection
