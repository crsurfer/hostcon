@extends('layout')

@section('title', __('Elegí tu hosting · Hostino'))

@section('content')
    <div class="storefront">
        <a class="text-link" href="{{ route('storefront.search', ['q' => $cart['name']]) }}">{{ __('Cambiar dominio') }}</a>
        <h1>{{ __('Elegí el hosting para') }} {{ $cart['name'] }}</h1>
        <p class="lead">{{ __('Los dos planes incluyen lo mismo. Elegí cómo pagar el hosting de tu sitio.') }}</p>
        <p class="sandbox-note">{{ __('Modo de prueba. No se harán cargos ni se registrarán dominios reales.') }}</p>
        <form id="hosting-payment" method="POST" action="{{ route('storefront.choose-plan') }}">
            @csrf
        </form>
        @include('plans', ['monthlyAvailable' => true, 'yearlyAvailable' => true])
        <p class="domain-cost">{{ __('El registro de') }} <strong>{{ $cart['name'] }}</strong> {{ __('se suma por separado al pedido.') }}</p>
    </div>
@endsection
