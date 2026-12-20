@extends('console-layout')

@section('title', __('Mi cuenta · Hostino'))

@section('content')
    <div class="dashboard">
        @if ($site)
            <h1>{{ $site->name }}</h1>
            <p>{{ $site->hostname }}</p>
            <div class="dashboard-panel">
                <h2>{{ __('Tu hosting') }}</h2>
                <p>{{ match ($site->status) {
                    'active' => $site->hasPaidHosting() ? __('Suscripción activa.') : __('Alojamiento de prueba activo.'),
                    'pending' => __('Esperando confirmación del pago.'),
                    'canceled' => __('Suscripción cancelada.'),
                    default => __('Tu sitio todavía no tiene alojamiento activo.'),
                } }}</p>
                <div class="actions">
                    <a class="button" href="{{ route('hosting.show') }}">{{ $site->status === 'active' ? __('Gestionar hosting') : __('Ver mi plan') }}</a>
                </div>
            </div>
        @else
            @auth
                <section class="welcome">
                    <h1>{{ __('Mi cuenta') }}</h1>
                    <button class="quick" data-search>@include('nav-icon',['icon'=>'search']) {{ __('Buscar dominios y herramientas') }} <kbd>Ctrl K</kbd></button>
                    <div class="shortcuts">
                        @foreach (['domains'=>['globe',__('Dominios'),$domains->count() + (int) $showPlatform], 'dns'=>['server',__('Zonas DNS'),$zones->count() + (int) $showPlatform], 'billing'=>['billing',__('Pedidos'),$orders->count()]] as $key=>[$icon,$label,$count])
                            <a href="{{ $key === 'domains' ? route('dashboard.domains') : route('dashboard.account',$key) }}">@include('nav-icon',['icon'=>$icon]) {{ $label }} <b>{{ $count }}</b> ›</a>
                        @endforeach
                    </div>
                </section>
                <h2 class="dm-title">{{ __('Mis dominios') }}</h2>
                @include('domain-list')
                <div class="actions">
                    <a class="button" href="{{ route('storefront.search') }}">{{ __('Buscar un dominio') }}</a>
                    <a class="text-link" href="{{ route('dashboard.account','migration') }}">{{ __('Migrar dominio') }}</a>
                </div>
            @else
                <h1>{{ __('Mi cuenta') }}</h1>
                <p class="lead">{{ __('Entrá a Hostino para consultar tus pedidos y gestionar tus servicios.') }}</p>
                <div class="actions">
                    <a class="button" href="{{ route('login') }}">{{ __('Iniciar sesión') }}</a>
                    <a class="text-link" href="{{ route('register') }}">{{ __('Crear cuenta') }}</a>
                </div>
            @endauth
        @endif
    </div>
@endsection
