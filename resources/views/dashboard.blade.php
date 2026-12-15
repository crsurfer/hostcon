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
                    <a class="text-link" href="{{ rtrim(config('hostcon.mysite_url'), '/') }}/dashboard">Cambiar de sitio</a>
                </div>
            </div>
        @else
            <h1>Mi cuenta</h1>
            <p class="lead">Entrá con tu cuenta de EpicStudio y elegí el sitio cuyo alojamiento querés gestionar.</p>
            <div class="actions">
                <a class="button" href="{{ rtrim(config('hostcon.mysite_url'), '/') }}/dashboard">Continuar con EpicStudio</a>
                <a class="text-link" href="{{ route('hosting.plans') }}">Ver planes de hosting</a>
            </div>
        @endif
    </div>
@endsection
