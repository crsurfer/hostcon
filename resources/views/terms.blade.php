@extends('trust-layout')

@section('trust-title', __('Términos de uso'))

@section('trust-body')
    <p class="lead">{{ __('Condiciones de uso del alojamiento, la cuenta y las herramientas de dominios de Hostino.') }}</p>
    <section>
        <h2>{{ __('Alojamiento y publicación') }}</h2>
        <p>{{ __('El alojamiento se contrata por sitio. Podés iniciar el pedido y consultar su estado en tu cuenta de Hostino. Usá el sitio y el panel para servicios y contenidos que tengas autorización para administrar.') }}</p>
    </section>
    <section>
        <h2>{{ __('Precios y renovaciones') }}</h2>
        <p>{{ __('Revisá el precio, el período de facturación y el precio de renovación antes de confirmar. El plan anual se paga por adelantado en un solo cobro por 12 meses. El equivalente mensual del primer año es orientativo y la renovación se cobra a la tarifa anual indicada. Consultá los') }} <a href="{{ route('hosting.plans') }}#planes">{{ __('planes de hosting') }}</a> {{ __('para comparar el cobro mensual y anual.') }}</p>
        <p>{{ __('Cuando el portal de facturación está habilitado, podés gestionar la suscripción desde') }} <a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ __('Mi cuenta') }}</a>{{ __('. El registro o la renovación de un dominio propio tienen costos distintos del alojamiento.') }}</p>
    </section>
    <section>
        <h2>{{ __('Dominios y DNS') }}</h2>
        <p>{{ __('Conectar un dominio que ya tenés permite usarlo como dirección de tu sitio. Si administrás los registros DNS en Hostino, revisá los cambios antes de guardarlos. Un registro DNS puede afectar servicios como el sitio web, el correo y las verificaciones de terceros.') }}</p>
    </section>
    <section>
        <h2>{{ __('Uso de la cuenta') }}</h2>
        <p>{{ __('Protegé el acceso a tu cuenta y compartí permisos solo con personas autorizadas. Si detectás un uso indebido o un problema de seguridad,') }} <a href="{{ route('security') }}">{{ __('envianos un aviso') }}</a>.</p>
    </section>
@endsection
