@extends('layout')

@section('title', __('Dominios y direcciones web | Hostino'))
@section('description', __('Publicá con la dirección de tu plan de Hostino o conectá el dominio de tu negocio.'))

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> {{ __('Dominios') }}</p>
    <h1>{{ __('Elegí dónde te van a encontrar') }}</h1>
    <p class="lead">{{ __('Publicá con la dirección que viene con el alojamiento o conectá un dominio propio desde el panel de tu sitio.') }}</p>
    <div class="actions">
        <a class="button" href="#dominio-propio">{{ __('Conectar mi dominio') }}</a>
        <a class="text-link" href="#direccion-incluida">{{ __('Ver la dirección incluida') }}</a>
    </div>

    <div class="section compact-section product-rows">
        <section id="direccion-incluida" aria-labelledby="included-address-heading">
            <h2 id="included-address-heading">{{ __('Dirección incluida') }}</h2>
            <p>{{ __('Cuando activás el hosting, tu sitio puede publicarse con la dirección web incluida en el plan. Esta opción te permite poner el sitio en línea antes de elegir un dominio propio.') }}</p>
            <a class="text-link" href="{{ route('hosting.plans') }}#planes">{{ __('Ver los planes') }} <span aria-hidden="true">→</span></a>
        </section>
        <section id="dominio-propio" aria-labelledby="own-domain-heading">
            <h2 id="own-domain-heading">{{ __('Dominio propio') }}</h2>
            <p>{{ __('Si ya tenés un dominio, entrá a tu sitio y abrí la sección') }} <strong>{{ __('Dominios') }}</strong>{{ __('. Ahí vas a ver los registros que tenés que configurar con tu proveedor de DNS.') }}</p>
            <p>{{ __('El registro y la renovación de un dominio propio se cobran por separado. Si tu proveedor también maneja el correo, conservá los registros de correo cuando conectes el sitio.') }}</p>
            <a class="text-link" href="{{ route('help') }}#dominios">{{ __('Ver ayuda con dominios') }} <span aria-hidden="true">→</span></a>
        </section>
        <section id="registro" aria-labelledby="registration-heading">
            <h2 id="registration-heading">{{ __('Registrar un dominio') }}</h2>
            <p>{{ __('Entrá al panel del sitio y abrí') }} <strong>{{ __('Dominios') }}</strong>{{ __('. Cuando el registro esté disponible para tu sitio, podés buscar un nombre y confirmar el precio antes de pagar.') }}</p>
            <p>{{ __('También podés registrar el dominio en otro proveedor y conectarlo después al sitio.') }}</p>
            <a class="text-link" href="{{ route('storefront.search') }}">{{ __('Buscar un dominio') }} <span aria-hidden="true">→</span></a>
        </section>
    </div>
@endsection
