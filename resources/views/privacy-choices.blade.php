@extends('trust-layout')

@section('trust-title', 'Opciones de privacidad')

@section('trust-body')
    <p class="lead">Administrá lo que este navegador recuerda y consultá cómo enviar una solicitud sobre tus datos.</p>
    <section>
        <h2>Preferencia de apariencia</h2>
        <p>Si elegís Claro u Oscuro, Hostino recuerda esa opción en este navegador. Elegí Sistema para borrar esa preferencia y volver a seguir la configuración de tu dispositivo.</p>
        <div class="privacy-theme" data-theme-picker hidden role="group" aria-label="Preferencia de apariencia">
            <button class="button" type="button" data-theme-choice="system" aria-pressed="true">Sistema</button>
            <button class="button" type="button" data-theme-choice="light" aria-pressed="false">Claro</button>
            <button class="button" type="button" data-theme-choice="dark" aria-pressed="false">Oscuro</button>
        </div>
    </section>
    <section>
        <h2>Cookies de sesión y seguridad</h2>
        <p>Hostino usa cookies para conservar la sesión y proteger los formularios. El proveedor de infraestructura puede usar cookies de seguridad cuando aplica sus controles de tráfico. Podés borrar los datos del sitio desde tu navegador. Esto puede cerrar tu sesión en Hostino.</p>
    </section>
    <section>
        <h2>Solicitudes sobre tus datos</h2>
        <p>Para consultar, corregir o solicitar que se eliminen datos asociados a tu cuenta, usá el <a href="{{ route('privacy') }}#contacto">formulario de privacidad</a>.</p>
    </section>
@endsection
