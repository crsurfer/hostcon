@extends('layout')

@section('title', 'Centro de ayuda | Hostino')
@section('description', 'Encontrá cómo activar el hosting, conectar tu dominio y gestionar tu plan en Hostino.')

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> Centro de ayuda</p>
    <h1>Ayuda para publicar y gestionar tu sitio</h1>
    <p class="lead">Encontrá respuestas sobre activación, dominios y renovaciones.</p>
    <div class="actions help-topics" aria-label="Temas de ayuda">
        <a href="#publicacion">Publicación</a>
        <a href="#dominios">Dominios y correo</a>
        <a href="#facturacion">Facturación</a>
    </div>

    <section class="section compact-section faq" id="publicacion" aria-labelledby="publishing-heading">
        <h2 id="publishing-heading">Publicación</h2>
        <details>
            <summary>¿Cómo contrato alojamiento para mi sitio?</summary>
            <p>Abrí el sitio en EpicStudio e iniciá la publicación. El panel te lleva a Hostino con el sitio seleccionado para que elijás tu plan.</p>
            <p><a href="{{ route('epic') }}#activar">Ver los pasos de activación</a></p>
        </details>
        <details>
            <summary>¿Qué hago si el enlace de activación venció?</summary>
            <p>Volvé al panel de tu sitio en EpicStudio y abrí de nuevo la opción de publicación para generar otro enlace.</p>
        </details>
    </section>

    <section class="section compact-section faq" id="dominios" aria-labelledby="domain-help-heading">
        <h2 id="domain-help-heading">Dominios y correo</h2>
        <details>
            <summary>¿Necesito un dominio propio para publicar?</summary>
            <p>Podés usar la dirección incluida en tu plan y conectar un dominio propio más adelante.</p>
            <p><a href="{{ route('domains') }}">Comparar las opciones de dominio</a></p>
        </details>
        <details>
            <summary>¿Cómo conecto un dominio que ya tengo?</summary>
            <p>Abrí la sección Dominios del sitio y seguí las instrucciones de DNS que aparecen en el panel.</p>
        </details>
        <details id="correo" open>
            <summary>¿Puedo seguir usando mi correo empresarial?</summary>
            <p>Sí. Tus buzones se gestionan con tu proveedor de correo, como Google Workspace. Conservá los registros de correo al conectar tu dominio.</p>
        </details>
    </section>

    <section class="section compact-section faq" id="facturacion" aria-labelledby="billing-heading">
        <h2 id="billing-heading">Facturación</h2>
        <details>
            <summary>¿Dónde veo el precio de renovación?</summary>
            <p>La página de planes muestra el precio inicial y la renovación del plan anual. El precio del plan mensual se indica por mes.</p>
            <p><a href="{{ route('hosting.plans') }}#planes">Consultar precios y renovaciones</a></p>
        </details>
        <details>
            <summary>¿Dónde gestiono mi suscripción?</summary>
            <p>Entrá al panel de tu sitio, abrí el alojamiento y elegí <strong>Gestionar suscripción</strong> para ver las opciones disponibles.</p>
        </details>
    </section>
@endsection
