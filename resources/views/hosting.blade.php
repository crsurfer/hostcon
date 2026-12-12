@extends('layout')

@section('title', 'Activá el hosting · HOSTCON')

@section('content')
    <h1>Hosting para {{ $site->name }}</h1>
    <p>Dirección incluida <strong>{{ $site->hostname }}</strong></p>
    @if ($simulated)
        <p role="status">Modo de prueba. El checkout simulado no genera cargos.</p>
    @endif
    @if ($site->status === 'active' || ($site->stripe_subscription_id !== null && $site->status === 'inactive'))
        <p role="status">{{ $site->status === 'active' ? 'Tu alojamiento está activo.' : 'Tu alojamiento requiere atención.' }}</p>
        <form method="POST" action="{{ route('hosting.manage') }}">
            @csrf
            <button class="button" type="submit">{{ $simulated ? 'Cancelar alojamiento de prueba' : 'Gestionar suscripción' }}</button>
        </form>
        <p><a href="{{ rtrim(config('hostcon.mysite_url'), '/') . '/sites/' . $site->getKey() . '/domains' }}">Conectar dominio propio en EpicStudio</a></p>
    @else
        @if ($site->status === 'pending')
            <p role="status">Si ya pagaste, volvé a cargar esta página después de recibir la confirmación.</p>
        @endif
        @if (! $checkoutAvailable)
            <p role="status">El checkout todavía no está habilitado en este entorno.</p>
        @endif
        <form id="hosting-payment" method="POST" action="{{ route('hosting.checkout') }}">@csrf</form>
        @include('plans')
    @endif
    <p><a href="{{ rtrim(config('hostcon.mysite_url'), '/') . '/sites/' . $site->getKey() }}">Volver a tu sitio en EpicStudio</a></p>
@endsection
