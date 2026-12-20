@extends('trust-layout')

@section('trust-title', __('Reportar un problema de seguridad'))

@section('trust-body')
    <p class="lead">{{ __('Usá este canal para avisarnos si encontraste un problema que pueda afectar a Hostino, una cuenta o los datos de un cliente.') }}</p>
    <section>
        <h2>{{ __('Qué incluir') }}</h2>
        <ul>
            <li>{{ __('La página o función afectada y cuándo observaste el problema.') }}</li>
            <li>{{ __('Qué pasó y qué información o cuenta podría verse afectada.') }}</li>
            <li>{{ __('Un correo donde podamos contactarte.') }}</li>
        </ul>
        <p>{{ __('Quitá del mensaje cualquier contraseña, token, dato de tarjeta o información personal de otras personas. Para consultas sobre el uso del servicio, visitá el') }} <a href="{{ route('help') }}">{{ __('centro de ayuda') }}</a>.</p>
    </section>
    <section id="contacto">
        <h2>{{ __('Enviar aviso') }}</h2>
        @include('trust-request-form', ['action' => 'security.submit', 'messageLabel' => __('Descripción del problema')])
    </section>
@endsection
