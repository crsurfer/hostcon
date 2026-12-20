@extends('layout')

@section('title', __('Centro de ayuda | Hostino'))
@section('description', __('Encontrá cómo activar el hosting, conectar tu dominio y gestionar tu plan en Hostino.'))

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> {{ __('Centro de ayuda') }}</p>
    <h1>{{ __('Ayuda para publicar y gestionar tu sitio') }}</h1>
    <p class="lead">{{ __('Encontrá respuestas sobre activación, dominios y renovaciones.') }}</p>
    <div class="actions help-topics" aria-label="{{ __('Temas de ayuda') }}">
        <a href="#publicacion">{{ __('Publicación') }}</a>
        <a href="#dominios">{{ __('Dominios y correo') }}</a>
        <a href="#facturacion">{{ __('Facturación') }}</a>
    </div>

    <section class="section compact-section faq" id="publicacion" aria-labelledby="publishing-heading">
        <h2 id="publishing-heading">{{ __('Publicación') }}</h2>
        <details>
            <summary>{{ __('¿Cómo contrato alojamiento para mi sitio?') }}</summary>
            <p>{{ __('Si ya creaste tu sitio en EpicStudio, activá el hosting desde el panel del sitio. Para registrar un dominio nuevo con el alojamiento, buscá el nombre en Hostino y elegí cómo pagar.') }}</p>
            <p><a href="{{ route('storefront.search') }}">{{ __('Buscar un dominio') }}</a></p>
        </details>
        <details>
            <summary>{{ __('¿Qué incluyen los dos planes?') }}</summary>
            <p>{{ __('Ambos incluyen') }} @include('hosting-inclusions') {{ __('y una dirección web. Podés conectar tu propio dominio. El registro, la renovación del dominio y el correo empresarial se pagan por separado.') }}</p>
        </details>
        <details>
            <summary>{{ __('¿Qué hago si el enlace de activación venció?') }}</summary>
            <p>{{ __('Entrá a') }} <a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ __('Mi cuenta') }}</a> {{ __('para ver tus pedidos o iniciar una nueva búsqueda.') }}</p>
        </details>
    </section>

    <section class="section compact-section faq" id="dominios" aria-labelledby="domain-help-heading">
        <h2 id="domain-help-heading">{{ __('Dominios y correo') }}</h2>
        <details>
            <summary>{{ __('¿Necesito un dominio propio para publicar?') }}</summary>
            <p>{{ __('Podés usar la dirección incluida en tu plan y conectar un dominio propio más adelante.') }}</p>
            <p><a href="{{ route('domains') }}">{{ __('Comparar las opciones de dominio') }}</a></p>
        </details>
        <details>
            <summary>{{ __('¿Cómo conecto un dominio que ya tengo?') }}</summary>
            <p>{{ __('Abrí la sección Dominios del sitio y seguí las instrucciones de DNS que aparecen en el panel.') }}</p>
        </details>
        <details id="correo" open>
            <summary>{{ __('¿Puedo seguir usando mi correo empresarial?') }}</summary>
            <p>{{ __('Sí. Tus buzones se gestionan con tu proveedor de correo, como Google Workspace. Conservá los registros de correo al conectar tu dominio.') }}</p>
        </details>
    </section>

    <section class="section compact-section faq" id="facturacion" aria-labelledby="billing-heading">
        <h2 id="billing-heading">{{ __('Facturación') }}</h2>
        <details>
            <summary>{{ __('¿Dónde veo el precio de renovación?') }}</summary>
            <p>{{ __('El plan mensual cuesta US$') }}{{ number_format(config('hostcon.monthly') / 100, 2) }} {{ __('al mes. El anual se cobra en un solo pago de US$') }}{{ number_format(config('hostcon.first_year') / 100, 2) }} {{ __('por los primeros 12 meses y se renueva por US$') }}{{ number_format(config('hostcon.yearly') / 100, 2) }} {{ __('al año. El precio por mes del plan anual es una referencia para comparar.') }}</p>
            <p><a href="{{ route('hosting.plans') }}#planes">{{ __('Consultar precios y renovaciones') }}</a></p>
        </details>
        <details>
            <summary>{{ __('¿Dónde gestiono mi suscripción?') }}</summary>
            <p>{{ __('Entrá al panel de tu sitio, abrí el alojamiento y elegí') }} <strong>{{ __('Gestionar suscripción') }}</strong> {{ __('para ver las opciones disponibles.') }}</p>
        </details>
    </section>
@endsection
