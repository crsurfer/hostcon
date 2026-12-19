@extends('layout')

@section('title', 'Mi cuenta · Hostino')

@section('content')
    <div class="dashboard">
        @if ($site)
            @include('dashboard-nav')
            <h1>{{ $site->name }}</h1>
            <p>{{ $site->hostname }}</p>
            <div class="dashboard-panel">
                <h2>Tu hosting</h2>
                <p>{{ match ($site->status) {
                    'active' => $site->hasPaidHosting() ? 'Suscripción activa.' : 'Alojamiento de prueba activo.',
                    'pending' => 'Esperando confirmación del pago.',
                    'canceled' => 'Suscripción cancelada.',
                    default => 'Tu sitio todavía no tiene alojamiento activo.',
                } }}</p>
                <div class="actions">
                    <a class="button" href="{{ route('hosting.show') }}">{{ $site->status === 'active' ? 'Gestionar hosting' : 'Ver mi plan' }}</a>
                </div>
            </div>
        @else
            <h1>Mi cuenta</h1>
            @auth
                <h2 class="dm-title">Mis dominios</h2>
                @include('domain-list')
                <h2 class="dm-title">Pedidos y pagos</h2>
                @include('storefront-orders')
                <div class="actions">
                    <a class="button" href="{{ route('storefront.search') }}">Buscar un dominio</a>
                    <a class="text-link" href="{{ route('dashboard.domains') }}">Mis dominios</a>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="quiet-button" type="submit">Cerrar sesión</button></form>
                </div>
            @else
                <p class="lead">Entrá a Hostino para consultar tus pedidos y gestionar tus servicios.</p>
                <div class="actions">
                    <a class="button" href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="text-link" href="{{ route('register') }}">Crear cuenta</a>
                </div>
            @endauth
        @endif
    </div>
@endsection
