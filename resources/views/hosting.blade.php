@extends('layout')

@section('title', 'Activá el hosting · Hostino')

@section('content')
    @include('dashboard-nav')
    <h1>Hosting para {{ $site->name }}</h1>
    <p>Dirección incluida <strong>{{ $site->hostname }}</strong></p>
    @if ($simulated)
        <p role="status">Modo de prueba. El checkout simulado no genera cargos.</p>
    @elseif ($sandbox)
        <p role="status">Stripe Sandbox. Usá una tarjeta de prueba. Esta sesión no genera cargos reales.</p>
    @endif
    @if ($site->status === 'active' || ($site->stripe_subscription_id !== null && $site->status === 'inactive'))
        <p role="status">{{ $site->status === 'active' ? 'Tu alojamiento está activo.' : 'Tu alojamiento requiere atención.' }}</p>
        <p>@include('hosting-inclusions').</p>
        <form method="POST" action="{{ route('hosting.manage') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <button class="button" type="submit">{{ $simulated && $site->stripe_subscription_id === null ? 'Cancelar alojamiento de prueba' : 'Gestionar suscripción' }}</button>
        </form>
        <p><a href="{{ route('dashboard.domains') }}">Gestionar dominios</a></p>
    @else
        @if ($site->status === 'pending')
            <p role="status">Si ya pagaste, volvé a cargar esta página después de recibir la confirmación.</p>
        @endif
        @if (! $checkoutAvailable)
            <p role="status">El checkout todavía no está habilitado en este entorno.</p>
        @endif
        <form id="hosting-payment" method="POST" action="{{ route('hosting.checkout') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
        </form>
        @include('plans')
    @endif
    <p><a href="{{ rtrim(config('hostcon.mysite_url'), '/') . '/sites/' . $site->getKey() }}">Volver a tu sitio en EpicStudio</a></p>
@endsection
