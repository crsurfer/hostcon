@extends('console-layout')

@section('title', __('Activá el hosting · Hostino'))

@section('content')
    <h1>{{ __('Hosting para') }} {{ $site->name }}</h1>
    <p>{{ __('Dirección incluida') }} <strong>{{ $site->hostname }}</strong></p>
    @if ($simulated)
        <p role="status">{{ __('Modo de prueba. El checkout simulado no genera cargos.') }}</p>
    @elseif ($sandbox)
        <p role="status">{{ __('Stripe Sandbox. Usá una tarjeta de prueba. Esta sesión no genera cargos reales.') }}</p>
    @endif
    @if ($site->status === 'active' || ($site->stripe_subscription_id !== null && $site->status === 'inactive'))
        <p role="status">{{ $site->status === 'active' ? __('Tu alojamiento está activo.') : __('Tu alojamiento requiere atención.') }}</p>
        <p>@include('hosting-inclusions').</p>
        <form method="POST" action="{{ route('hosting.manage') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <button class="button" type="submit">{{ $simulated && $site->stripe_subscription_id === null ? __('Cancelar alojamiento de prueba') : __('Gestionar suscripción') }}</button>
        </form>
        <p><a href="{{ route('dashboard.domains') }}">{{ __('Gestionar dominios') }}</a></p>
    @else
        @if ($site->status === 'pending')
            <p role="status">{{ __('Si ya pagaste, volvé a cargar esta página después de recibir la confirmación.') }}</p>
        @endif
        @if (! $checkoutAvailable)
            <p role="status">{{ __('El checkout todavía no está habilitado en este entorno.') }}</p>
        @endif
        <form id="hosting-payment" method="POST" action="{{ route('hosting.checkout') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
        </form>
        @include('plans')
    @endif
    <p><a href="{{ rtrim(config('hostcon.mysite_url'), '/') . '/sites/' . $site->getKey() }}">{{ __('Volver a tu sitio en EpicStudio') }}</a></p>
@endsection
