@extends('layout')

@section('title', $registering ? __('Crear cuenta · Hostino') : __('Iniciar sesión · Hostino'))

@section('main-class', 'shell account-page')

@section('content')
    <div class="storefront storefront-account">
        <h1>{{ $registering ? __('Creá tu cuenta') : __('Iniciá sesión') }}</h1>
        @if (session('password_reset'))
            <p role="status">{{ __('Tu contraseña cambió. Iniciá sesión con la nueva contraseña.') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert">@foreach ($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul>
        @endif
        @if (isset($google['user_id']))
            <p>{{ __('Vinculá Google a tu cuenta de Hostino para entrar de las dos formas.') }} <strong>{{ $google['email'] }}</strong></p>
            <form class="trust-form" method="POST" action="{{ route('google.link') }}">
                @csrf
                <label>{{ __('Contraseña actual') }}<input type="password" name="current_password" autocomplete="current-password" required maxlength="72"></label>
                <button class="button">{{ __('Vincular y entrar') }}</button>
            </form>
            @if ($google['can_reset'])
                <details @if(old('reset')) open @endif>
                    <summary>{{ __('¿Olvidaste tu contraseña?') }}</summary>
                    <form class="trust-form" method="POST" action="{{ route('google.link') }}">
                        @csrf
                        <input type="hidden" name="reset" value="1">
                        @include('password-fields')
                        <button class="button">{{ __('Cambiar contraseña y vincular Google') }}</button>
                    </form>
                </details>
            @endif
            <p class="account-switch"><a href="{{ route('login') }}">{{ __('Usar otra cuenta') }}</a></p>
        @elseif (isset($google))
            <form class="trust-form" method="POST" action="{{ route('google.register') }}">
                @csrf
                <p>{{ __('Vas a crear tu cuenta con') }} <strong>{{ $google['email'] }}</strong>.</p>
                @include('checkout-consent')
                <button class="button" type="submit">{{ __('Crear cuenta con Google') }}</button>
            </form>
            <p class="account-switch"><a href="{{ route('login') }}">{{ __('Usar otra cuenta') }}</a></p>
        @else
            @php($googleEnabled = filled(config('services.google.client_id')) && filled(config('services.google.client_secret')))
            @if ($googleEnabled || app()->isLocal())
                <form method="POST" action="{{ route('google.start') }}">
                    @csrf
                    <button type="submit" class="google-button" @disabled(! $googleEnabled)>
                        <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.07 5.07 0 0 1-2.2 3.32v2.76h3.56c2.08-1.92 3.28-4.74 3.28-8.09Z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.56-2.76c-.98.66-2.23 1.04-3.72 1.04-2.86 0-5.29-1.93-6.16-4.53H2.17v2.84A11 11 0 0 0 12 23Z"/>
                            <path fill="#FBBC05" d="M5.84 14.09a6.6 6.6 0 0 1 0-4.18V7.07H2.17a11 11 0 0 0 0 9.86Z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.07.56 4.21 1.65l3.15-3.15A10.56 10.56 0 0 0 12 1a11 11 0 0 0-9.83 6.07l3.67 2.84C6.71 7.31 9.14 5.38 12 5.38Z"/>
                        </svg>
                        {{ __('Continuar con Google') }}
                        @unless ($googleEnabled)<small>{{ __('Próximamente') }}</small>@endunless
                    </button>
                </form>
                @if (! $registering && $googleEnabled && ! \App\Notifications\RecoverPassword::available())
                    <small>{{ __('¿Olvidaste tu contraseña? Probá con Google usando el mismo correo.') }}</small>
                @endif
                <div class="account-divider">{{ __('o usá tu correo') }}</div>
            @endif
            <form class="trust-form" method="POST" action="{{ route($registering ? 'register.submit' : 'login.submit') }}">
                @csrf
                @if ($registering)
                    <label>{{ __('Nombre') }}<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="100"></label>
                @endif
                <label>{{ __('Correo') }}<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="254"></label>
                <label>{{ __('Contraseña') }}{{ $registering ? ' '.__('(mínimo 8 caracteres)') : '' }}<input type="password" name="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" required maxlength="72" @if($registering) minlength="8" @endif></label>
                @if ($registering)
                    <label>{{ __('Confirmá tu contraseña') }}<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" maxlength="72"></label>
                    @include('checkout-consent')
                @endif
                <button class="button" type="submit">{{ $registering ? __('Crear cuenta') : __('Entrar') }}</button>
            </form>
            @if (! $registering && \App\Notifications\RecoverPassword::available())
                <p class="account-switch"><a href="{{ route('password.request') }}">{{ __('¿Olvidaste tu contraseña?') }}</a></p>
            @endif
            <p class="account-switch"><a href="{{ route($registering ? 'login' : 'register') }}">{{ $registering ? __('Ya tengo una cuenta') : __('Crear una cuenta en Hostino') }}</a></p>
        @endif
    </div>
@endsection
