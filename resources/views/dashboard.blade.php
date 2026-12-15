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
                <a class="button" href="{{ route('hosting.show') }}">{{ $site->status === 'active' ? 'Gestionar hosting' : 'Ver mi plan' }}</a>
            </div>
        @else
            <h1>Mi cuenta</h1>
            <p class="lead">Para entrar al panel, abrí tu sitio en EpicStudio y seleccioná la opción de alojamiento.</p>
            <div class="actions">
                <a class="button" href="{{ route('epic') }}#activar">Ver cómo activar mi cuenta</a>
                <a class="text-link" href="{{ route('hosting.plans') }}">Ver planes de hosting</a>
            </div>
        @endif
    </div>
@endsection
