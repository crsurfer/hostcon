@extends('console-layout')

@section('title', 'Mi cuenta · Hostino')

@section('content')
    <div class="dashboard">
        @if ($site)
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
            @auth
                <section class="welcome">
                    <h1>Mi cuenta</h1>
                    <button class="quick" data-search>@include('nav-icon',['icon'=>'search']) Buscar dominios y herramientas <kbd>Ctrl K</kbd></button>
                    <div class="shortcuts">
                        @foreach (['domains'=>['globe','Dominios',$domains->count()], 'dns'=>['server','Zonas DNS',$zones->count()], 'billing'=>['billing','Pedidos',$orders->count()]] as $key=>[$icon,$label,$count])
                            <a href="{{ $key === 'domains' ? route('dashboard.domains') : route('dashboard.account',$key) }}">@include('nav-icon',['icon'=>$icon]) {{ $label }} <b>{{ $count }}</b> ›</a>
                        @endforeach
                    </div>
                </section>
                <h2 class="dm-title">Mis dominios</h2>
                @include('domain-list')
                <div class="actions">
                    <a class="button" href="{{ route('storefront.search') }}">Buscar un dominio</a>
                    <a class="text-link" href="{{ route('dashboard.account','migration') }}">Migrar dominio</a>
                </div>
            @else
                <h1>Mi cuenta</h1>
                <p class="lead">Entrá a Hostino para consultar tus pedidos y gestionar tus servicios.</p>
                <div class="actions">
                    <a class="button" href="{{ route('login') }}">Iniciar sesión</a>
                    <a class="text-link" href="{{ route('register') }}">Crear cuenta</a>
                </div>
            @endauth
        @endif
    </div>
@endsection
