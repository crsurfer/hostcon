@extends('trust-layout')

@section('trust-title', 'Términos de uso')

@section('trust-body')
    <p class="lead">Condiciones de uso del alojamiento, la cuenta y las herramientas de dominios de Hostino.</p>
    <section>
        <h2>Alojamiento y publicación</h2>
        <p>El alojamiento se contrata por sitio. Podés iniciarlo desde el panel de EpicStudio y gestionar el plan en Hostino. La disponibilidad para publicar depende del estado del alojamiento. Usá el sitio y el panel para servicios y contenidos que tengas autorización para administrar.</p>
    </section>
    <section>
        <h2>Precios y renovaciones</h2>
        <p>Revisá el precio, el período de facturación y el precio de renovación antes de confirmar. El importe del primer año puede ser distinto del importe de renovación. Consultá los <a href="{{ route('hosting.plans') }}#planes">planes de hosting</a> para comparar el cobro mensual y anual.</p>
        <p>Cuando el portal de facturación está habilitado, podés gestionar la suscripción desde <a href="{{ route('dashboard') }}">Mi cuenta</a>. El registro o la renovación de un dominio propio tienen costos distintos del alojamiento.</p>
    </section>
    <section>
        <h2>Dominios y DNS</h2>
        <p>Conectar un dominio que ya tenés permite usarlo como dirección de tu sitio. Si administrás los registros DNS en Hostino, revisá los cambios antes de guardarlos. Un registro DNS puede afectar servicios como el sitio web, el correo y las verificaciones de terceros.</p>
    </section>
    <section>
        <h2>Uso de la cuenta</h2>
        <p>Protegé el acceso a tu cuenta y compartí permisos solo con personas autorizadas. Si detectás un uso indebido o un problema de seguridad, <a href="{{ route('security') }}">envianos un aviso</a>.</p>
    </section>
@endsection
