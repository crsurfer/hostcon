@extends('trust-layout')

@section('trust-title', 'Política de privacidad')

@section('trust-body')
    <p class="lead">Cómo usa Hostino los datos cuando visitás el sitio, activás el alojamiento o gestionás tu cuenta.</p>
    <section>
        <h2>Datos que usa Hostino</h2>
        <p>Cuando abrís el alojamiento desde EpicStudio, Hostino recibe el nombre, el correo y los identificadores vinculados al sitio y a su cuenta, además de la dirección web. Los usa para asociar el sitio al alojamiento y mostrarte el estado del servicio.</p>
        <p>Al activar y gestionar el alojamiento, Hostino guarda el estado del plan y las referencias necesarias para conciliar la suscripción. Cuando el cobro está habilitado, ingresás los datos de la tarjeta en el portal de pago de Stripe.</p>
    </section>
    <section>
        <h2>Infraestructura y proveedores</h2>
        <p>Hostino usa AWS para operar la aplicación y Cloudflare para entregar el sitio y gestionar los servicios DNS habilitados en el panel. EpicStudio recibe el estado del alojamiento necesario para habilitar la publicación de tu sitio.</p>
        <p>El navegador conserva la sesión y puede guardar el tema que elegiste. Consultá <a href="{{ route('privacy.choices') }}">tus opciones de privacidad</a> para administrar esas preferencias.</p>
    </section>
    <section id="contacto">
        <h2>Solicitudes sobre tus datos</h2>
        <p>Usá este formulario para consultar qué información guarda Hostino, pedir que se corrija o solicitar su eliminación. Indicá el sitio asociado para que podamos identificar la cuenta. Podemos pedirte que confirmes que sos su titular.</p>
        @include('trust-request-form', ['action' => 'privacy.submit', 'messageLabel' => 'Tu solicitud'])
    </section>
@endsection
