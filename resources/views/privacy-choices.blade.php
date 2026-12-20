@extends('trust-layout')

@section('trust-title', __('Opciones de privacidad'))

@section('trust-body')
    <h2>{{ __('Idioma del sitio') }}</h2>
    <p>{{ __('El idioma se elige según tu país o navegador. Si elegís otro, lo recordamos durante un año en este navegador. Elegí Automático para borrar esa preferencia.') }}</p>
    <p class="lead">{{ __('Administrá lo que este navegador recuerda y consultá cómo enviar una solicitud sobre tus datos.') }}</p>
    <section>
        <h2>{{ __('Preferencia de apariencia') }}</h2>
        <p>{{ __('Si elegís Claro u Oscuro, Hostino recuerda esa opción en este navegador. Elegí Sistema para borrar esa preferencia y volver a seguir la configuración de tu dispositivo.') }}</p>
        <div class="privacy-theme" data-theme-picker hidden role="group" aria-label="{{ __('Preferencia de apariencia') }}">
            <button class="button" type="button" data-theme-choice="system" aria-pressed="true">{{ __('Sistema') }}</button>
            <button class="button" type="button" data-theme-choice="light" aria-pressed="false">{{ __('Claro') }}</button>
            <button class="button" type="button" data-theme-choice="dark" aria-pressed="false">{{ __('Oscuro') }}</button>
        </div>
    </section>
    <section>
        <h2>{{ __('Cookies de sesión y seguridad') }}</h2>
        <p>{{ __('Hostino usa cookies para conservar la sesión y proteger los formularios. El proveedor de infraestructura puede usar cookies de seguridad cuando aplica sus controles de tráfico. Podés borrar los datos del sitio desde tu navegador. Esto puede cerrar tu sesión en Hostino.') }}</p>
    </section>
    <section>
        <h2>{{ __('Solicitudes sobre tus datos') }}</h2>
        <p>{{ __('Para consultar, corregir o solicitar que se eliminen datos asociados a tu cuenta, usá el') }} <a href="{{ route('privacy') }}#contacto">{{ __('formulario de privacidad') }}</a>.</p>
    </section>
@endsection
