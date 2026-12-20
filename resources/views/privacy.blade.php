@extends('trust-layout')

@section('trust-title', __('Política de privacidad'))

@section('trust-body')
    <p class="lead">{{ __('Cómo usa Hostino los datos cuando visitás el sitio, activás el alojamiento o gestionás tu cuenta.') }}</p>
    <section>
        <h2>{{ __('Datos que usa Hostino') }}</h2>
        <p>{{ __('Al crear una cuenta guardamos tu nombre, correo y un hash de tu contraseña. Usamos el dominio y los datos del pedido para mostrar el estado del servicio y gestionar la facturación. Si elegís vincular un sitio desde un socio de integración, recibimos los datos necesarios para asociarlo al alojamiento.') }}</p>
        <p>{{ __('Al activar y gestionar el alojamiento, Hostino guarda el estado del plan y las referencias necesarias para conciliar la suscripción. Cuando el cobro está habilitado, ingresás los datos de la tarjeta en el portal de pago de Stripe.') }}</p>
    </section>
    <section>
        <h2>{{ __('Infraestructura y proveedores') }}</h2>
        <p>{{ __('Hostino usa AWS para operar la aplicación y Cloudflare para entregar el sitio y gestionar los servicios DNS habilitados en el panel. Cuando vinculás un sitio de un socio de integración, compartimos con ese socio el estado del alojamiento.') }}</p>
        <p>{{ __('El navegador conserva la sesión y puede guardar el tema que elegiste. Consultá') }} <a href="{{ route('privacy.choices') }}">{{ __('tus opciones de privacidad') }}</a> {{ __('para administrar esas preferencias.') }}</p>
    </section>
    <section id="contacto">
        <h2>{{ __('Solicitudes sobre tus datos') }}</h2>
        <p>{{ __('Usá este formulario para consultar qué información guarda Hostino, pedir que se corrija o solicitar su eliminación. Indicá el sitio asociado para que podamos identificar la cuenta. Podemos pedirte que confirmes que sos su titular.') }}</p>
        @include('trust-request-form', ['action' => 'privacy.submit', 'messageLabel' => __('Tu solicitud')])
    </section>
@endsection
