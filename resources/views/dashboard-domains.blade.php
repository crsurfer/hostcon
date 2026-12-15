@extends('layout')

@section('title', 'Dominios · Hostino')

@section('content')
    <div class="dashboard">
        @if ($site)
            @include('dashboard-nav')
        @endif
        <h1>Dominios</h1>
        @if (! $site && auth()->check())
            <p>Dominios de tus pedidos en Hostino.</p>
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
