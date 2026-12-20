@extends('layout')

@section('title', __('Revisá tu pedido · Hostino'))

@section('content')
    <div class="storefront">
        <a class="text-link" href="{{ route('storefront.plan') }}">{{ __('Cambiar plan') }}</a>
        <h1>{{ __('Revisá tu pedido') }}</h1>
        <div class="cart-summary">
            <dl>
                <div><dt>{{ $cart['name'] }} <small>{{ __('Registro por un año') }}</small></dt><dd>US${{ number_format($cart['initial'] / 100, 2) }}</dd></div>
                <div><dt>Hosting {{ $cart['interval'] === 'yearly' ? __('anual') : __('mensual') }} <small>@include('hosting-inclusions')</small></dt><dd>US${{ number_format($hosting / 100, 2) }}</dd></div>
                <div><dt>{{ __('Total inicial') }}</dt><dd>US${{ number_format(($cart['initial'] + $hosting) / 100, 2) }}</dd></div>
            </dl>
            <p>{{ __('El hosting se renueva por US$') }}{{ number_format(config('hostcon.'.$cart['interval']) / 100, 2) }} {{ $cart['interval'] === 'yearly' ? __('al año') : __('al mes') }}.</p>
            <p>{{ __('La referencia de renovación del dominio es US$') }}{{ number_format($cart['renewal'] / 100, 2) }} {{ __('al año. La fecha prevista para iniciar la renovación se calcula 40 días antes del vencimiento.') }}</p>
        </div>
        @if ($errors->any())<p role="alert">{{ __($errors->first()) }}</p>@endif
        @if (! $ready)
            <p role="status">{{ __('El checkout todavía no está habilitado.') }}</p>
        @else
            <p class="sandbox-note">{{ __('Stripe Sandbox. No se mueve dinero real, no se registra el dominio y no se efectúan renovaciones.') }}</p>
            <form class="checkout-confirm" method="POST" action="{{ route(auth()->check() ? 'storefront.checkout' : 'storefront.account') }}">
                @csrf
                @include('checkout-consent')
                @auth
                    <label class="checkbox-label"><input type="checkbox" name="confirmed" required> {{ __('Revisé el total y las condiciones de renovación.') }}</label>
                    <button class="button" type="submit">{{ __('Continuar a Stripe') }}</button>
                @else
                    <div class="actions">
                        <button class="button" type="submit" name="account" value="register">{{ __('Crear cuenta y continuar') }}</button>
                        <button class="text-link" type="submit" name="account" value="login">{{ __('Ya tengo cuenta') }}</button>
                    </div>
                @endauth
            </form>
        @endif
    </div>
@endsection
