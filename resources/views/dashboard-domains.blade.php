@extends('layout')

@section('title', 'Dominios · Hostino')

@section('content')
    <div class="dashboard">
        @if ($site)
            @include('dashboard-nav')
        @endif
        <h1>Dominios</h1>
        @if (! $site && auth()->check())
            <section class="dashboard-panel" aria-labelledby="managed-dns-heading">
                <h2 id="managed-dns-heading">Zonas DNS administradas</h2>
                @if ($zones->isEmpty())
                    <p>Todavía no tenés zonas DNS vinculadas a tu cuenta.</p>
                @else
                    <ul class="domain-results">
                        @foreach ($zones as $zone)
                            <li><strong>{{ $zone->managed_domain }}</strong><a class="text-link" href="{{ route('dashboard.dns.index', ['zone' => $zone->getKey()]) }}">Abrir panel DNS</a></li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <h2>Dominios de tus pedidos</h2>
            @include('storefront-orders', ['orders' => $orders->where('status', 'paid')])
            <a class="text-link" href="{{ route('dashboard') }}">Volver a mi cuenta</a>
        @elseif (! $site)
            <p>Entrá a tu cuenta para ver los dominios de tu sitio.</p>
            <a class="button" href="{{ route('dashboard') }}">Mi cuenta</a>
        @else
            <div class="dashboard-panel">
                <h2>Dirección incluida</h2>
                <p>{{ $site->hostname }}</p>
            </div>
            <div class="dashboard-panel">
                <h2>Dominio propio</h2>
                @if (! $site->hasPaidHosting())
                    <p>La gestión de DNS requiere una suscripción activa.</p>
                    <a class="button" href="{{ route('hosting.show') }}">Ver mi hosting</a>
                @elseif ($site->managed_domain)
                    <p>{{ $site->managed_domain }}</p>
                    <a class="button" href="{{ route('dashboard.dns.index') }}">Gestionar registros DNS</a>
                @else
                    <p>Todavía no hay un dominio con DNS administrado en esta cuenta.</p>
                    <a class="text-link" href="{{ route('help') }}#dominios">Ayuda con dominios</a>
                @endif
            </div>
        @endif
    </div>
@endsection
