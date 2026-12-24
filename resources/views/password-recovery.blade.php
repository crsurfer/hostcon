@extends('layout')

@section('title', __('Recuperá tu cuenta').' · Hostino')
@section('main-class', 'shell account-page')

@section('content')
    <div class="storefront storefront-account">
        <h1>{{ $token ? __('Restablecer contraseña') : __('Recuperá tu cuenta') }}</h1>
        @if ($errors->any())
            <p role="alert">{{ __($errors->first()) }}</p>
        @endif
        @if (session('recovery_requested'))
            <p role="status">{{ __('Si existe una cuenta con ese correo, recibirás un enlace para cambiar tu contraseña. Revisá también la carpeta de spam.') }}</p>
        @else
            <form class="trust-form" method="POST" action="{{ route($token ? 'password.update' : 'password.email') }}">
                @csrf
                <label>{{ __('Correo') }}
                    <input type="email" name="email" autocomplete="email" value="{{ old('email') }}" required maxlength="254">
                </label>
                @if ($token)
                    <input type="hidden" name="token" value="{{ $token }}">
                    @include('password-fields')
                @endif
                <button class="button">{{ $token ? __('Guardar contraseña') : __('Enviar enlace') }}</button>
            </form>
        @endif
        <p class="account-switch"><a href="{{ route('login') }}">{{ __('Volver a iniciar sesión') }}</a></p>
    </div>
@endsection
