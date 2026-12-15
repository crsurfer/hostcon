@extends('layout')

@section('title', 'Dominios y direcciones web | Hostino')
@section('description', 'Publicá con la dirección de tu plan de Hostino o conectá el dominio de tu negocio.')

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> Dominios</p>
    <h1>Elegí dónde te van a encontrar</h1>
    <p class="lead">Publicá con la dirección que viene con el alojamiento o conectá un dominio propio desde el panel de tu sitio.</p>
    <div class="actions">
        <a class="button" href="#dominio-propio">Conectar mi dominio</a>
        <a class="text-link" href="#direccion-incluida">Ver la dirección incluida</a>
    </div>

    <div class="section compact-section product-rows">
        <section id="direccion-incluida" aria-labelledby="included-address-heading">
            <h2 id="included-address-heading">Dirección incluida</h2>
            <p>Cuando activás el hosting, tu sitio puede publicarse con la dirección web incluida en el plan. Esta opción te permite poner el sitio en línea antes de elegir un dominio propio.</p>
            <a class="text-link" href="{{ route('hosting.plans') }}#planes">Ver los planes <span aria-hidden="true">→</span></a>
        </section>
        <section id="dominio-propio" aria-labelledby="own-domain-heading">
            <h2 id="own-domain-heading">Dominio propio</h2>
            <p>Si ya tenés un dominio, entrá a tu sitio y abrí la sección <strong>Dominios</strong>. Ahí vas a ver los registros que tenés que configurar con tu proveedor de DNS.</p>
            <p>El registro y la renovación de un dominio propio se cobran por separado. Si tu proveedor también maneja el correo, conservá los registros de correo cuando conectes el sitio.</p>
            <a class="text-link" href="{{ route('epic') }}">Ir a la integración con EpicStudio <span aria-hidden="true">→</span></a>
        </section>
        <section id="registro" aria-labelledby="registration-heading">
            <h2 id="registration-heading">Registrar un dominio</h2>
            <p>Entrá al panel del sitio y abrí <strong>Dominios</strong>. Cuando el registro esté disponible para tu sitio, podés buscar un nombre y confirmar el precio antes de pagar.</p>
            <p>También podés registrar el dominio en otro proveedor y conectarlo después al sitio.</p>
            <a class="text-link" href="{{ config('hostcon.mysite_url') }}">Entrar al panel de EpicStudio <span aria-hidden="true">→</span></a>
        </section>
    </div>
@endsection
