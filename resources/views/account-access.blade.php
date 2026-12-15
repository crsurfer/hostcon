@extends('layout')

@section('title', $registering ? 'Crear cuenta · Hostino' : 'Iniciar sesión · Hostino')

@section('content')
    <div class="storefront storefront-account">
        <h1>{{ $registering ? 'Creá tu cuenta' : 'Iniciá sesión' }}</h1>
        @if ($errors->any())
            <ul role="alert">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        @endif
        <form class="trust-form" method="POST" action="{{ route($registering ? 'register.submit' : 'login.submit') }}">
            @csrf
            @if ($registering)
                <label>Nombre<input name="name" value="{{ old('name') }}" autocomplete="name" required maxlength="100"></label>
            @endif
            <label>Correo<input type="email" name="email" value="{{ old('email') }}" autocomplete="email" required maxlength="254"></label>
            <label>Contraseña<input type="password" name="password" autocomplete="{{ $registering ? 'new-password' : 'current-password' }}" required maxlength="72" @if($registering) minlength="12" @endif></label>
            @if ($registering)
                <label>Confirmá tu contraseña<input type="password" name="password_confirmation" autocomplete="new-password" required minlength="12" maxlength="72"></label>
                <label class="checkbox-label"><input type="checkbox" name="terms" required> <span>Acepto los <a href="{{ route('terms') }}">términos de uso</a> y la <a href="{{ route('privacy') }}">política de privacidad</a>.</span></label>
            @endif
            <button class="button" type="submit">{{ $registering ? 'Crear cuenta' : 'Entrar' }}</button>
        </form>
        <p><a href="{{ route($registering ? 'login' : 'register') }}">{{ $registering ? 'Ya tengo una cuenta' : 'Crear una cuenta en Hostino' }}</a></p>
    </div>
@endsection
