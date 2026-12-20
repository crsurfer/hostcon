@extends('layout')

@section('main-class', 'marketing')

@section('content')
    <section class="hero">
        <div class="shell hero-grid">
            <div>
                <h1>{{ __('Todo empieza con') }} <br>{{ __('tu dirección web.') }}</h1>
                <p class="lead">{{ __('Encontrá un dominio para tu negocio y elegí el alojamiento desde Hostino.') }}</p>
                <div class="actions">
                    <a href="{{ route('storefront.search') }}" class="button">{{ __('Buscar dominios') }}</a>
                    <a href="#hosting" class="text-link">{{ __('Comparar planes de hosting') }}</a>
                </div>
            </div>
            @include('hosting-illustration')
        </div>
        <aside class="shell hero-offer" aria-labelledby="hero-builder-heading">
            @include('nav-icon', ['icon' => 'window'])
            <div>
                <h2 id="hero-builder-heading">{{ __('¿Ya tenés un dominio?') }}</h2>
                <p>{{ __('Consultá las opciones para usar el nombre que tus clientes ya conocen.') }}</p>
            </div>
            <a class="text-link" href="{{ route('domains') }}#dominio-propio">{{ __('Ver cómo conectarlo') }}</a>
        </aside>
    </section>

    <section class="network-section" aria-labelledby="network-heading">
        <div class="shell network-shell">
            <div class="network-intro">
                <h2 id="network-heading">{{ __('Tu sitio está donde te busquen.') }}</h2>
                <p class="lead">{{ __('Conectá el nombre de tu negocio, activá el alojamiento y compartí una dirección propia.') }}</p>
            </div>
            <figure class="globe-stage">
                <canvas id="hostino-globe" width="720" height="470" aria-hidden="true"></canvas>
            </figure>
            <div class="network-benefits">
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'globe'])</span><h3>{{ __('Tu nombre en internet') }}</h3><p>{{ __('Usá la dirección incluida con el plan o conectá el dominio que ya pertenece a tu negocio.') }}</p><a href="{{ route('domains') }}">{{ __('Ver dominios') }}</a></article>
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'server'])</span><h3>{{ __('Tu web en línea') }}</h3><p>{{ __('Elegí un período de pago y activá el alojamiento desde el panel de tu sitio.') }}</p><a href="{{ route('hosting.plans') }}">{{ __('Comparar planes') }}</a></article>
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'publish'])</span><h3>{{ __('Tu sitio, paso a paso') }}</h3><p>{{ __('Revisá cómo funcionan el dominio, el alojamiento y el correo de tu negocio.') }}</p><a href="{{ route('help') }}">{{ __('Ver la guía') }}</a></article>
            </div>
        </div>
    </section>

    <nav class="quick-links" aria-label="{{ __('Productos y ayuda') }}">
        <div class="shell quick-links-grid">
            <a href="{{ route('domains') }}"><strong>{{ __('Dominios') }}</strong><span>{{ __('Explorar direcciones') }}</span></a>
            <a href="#crear-sitio"><strong>{{ __('Contratar en Hostino') }}</strong><span>{{ __('Conocer los pasos') }}</span></a>
            <a href="{{ route('hosting.plans') }}"><strong>{{ __('Hosting web') }}</strong><span>{{ __('Ver qué incluye') }}</span></a>
        </div>
    </nav>

    <section class="shell section builder-grid" id="crear-sitio" aria-labelledby="builder-heading">
        <div>
            <h2 id="builder-heading">{{ __('Del nombre al alojamiento') }}</h2>
            <p class="lead">{{ __('Elegí un dominio y revisá el precio de tu plan antes de pasar al checkout.') }}</p>
            <div class="actions"><a class="button" href="{{ route('storefront.search') }}">{{ __('Buscar mi dominio') }}</a></div>
        </div>
        <ol class="builder-steps">
            <li><strong>{{ __('Buscá el nombre.') }}</strong><p>{{ __('Compará el dominio exacto con otras extensiones.') }}</p></li>
            <li><strong>{{ __('Elegí el hosting.') }}</strong><p>{{ __('Revisá el precio del primer período y de renovación.') }}</p></li>
            <li><strong>{{ __('Revisá el pedido.') }}</strong><p>{{ __('Entrá a tu cuenta de Hostino y completá el checkout.') }}</p></li>
        </ol>
    </section>

    <section class="domain-band" id="ejemplos" aria-labelledby="examples-heading">
        <div class="shell section">
            <h2 id="examples-heading">{{ __('Empezá por lo que querés mostrar') }}</h2>
            <dl class="feature-grid">
                <div><dt>{{ __('Servicios profesionales') }}</dt><dd>{{ __('Explicá qué hacés, en qué zonas trabajás y cómo pedirte una cotización.') }}</dd></div>
                <div><dt>{{ __('Negocios locales') }}</dt><dd>{{ __('Mostrá tus horarios, ubicación y productos destacados para orientar a tus clientes.') }}</dd></div>
                <div><dt>{{ __('Portafolios') }}</dt><dd>{{ __('Presentá tus proyectos, contá cómo trabajás y dejá una forma clara de contactarte.') }}</dd></div>
            </dl>
            <a class="text-link" href="{{ route('storefront.search') }}">{{ __('Elegir un nombre para mi negocio') }}</a>
        </div>
    </section>

    @include('service-comparison')

    <section class="domain-band" id="dominios" aria-labelledby="domains-heading">
        <div class="shell section domain-grid">
            <div>
                <h2 id="domains-heading">{{ __('Una dirección para tu sitio') }}</h2>
                <p class="lead">{{ __('Elegí la dirección incluida con tu plan o usá el dominio que ya tiene tu negocio.') }}</p>
                <p class="actions"><a class="text-link" href="{{ route('domains') }}">{{ __('Ver opciones de dominio') }}</a></p>
            </div>
            <dl class="domain-options">
                <div><dt>{{ __('Dirección incluida') }}</dt><dd>{{ __('Podés publicar con la dirección web que viene con tu plan de hosting.') }}</dd></div>
                <div><dt>{{ __('Dominio propio') }}</dt><dd>{{ __('Si ya tenés un dominio, conectalo desde el panel de tu sitio. El registro y la renovación de un dominio propio tienen su propio costo.') }}</dd></div>
            </dl>
        </div>
    </section>

    <section class="shell section services-grid" aria-labelledby="services-heading">
        <div>
            <h2 id="services-heading">{{ __('Tu sitio, tu dominio y tu correo') }}</h2>
        </div>
        <div class="service-links">
            <a href="{{ route('hosting.plans') }}"><strong>{{ __('Alojamiento administrado') }}</strong><span>{{ __('Revisá qué incluye cada plan y cómo se renueva.') }}</span></a>
            <a href="{{ route('domains') }}#dominio-propio"><strong>{{ __('Conexión de dominio') }}</strong><span>{{ __('Usá la dirección que tus clientes ya conocen.') }}</span></a>
            <a href="{{ route('help') }}#correo"><strong>{{ __('Correo de tu negocio') }}</strong><span>{{ __('Conservá tus buzones al conectar la web.') }}</span></a>
        </div>
    </section>

    <section class="shell section faq" aria-labelledby="faq-heading">
        <h2 id="faq-heading">{{ __('Preguntas frecuentes') }}</h2>
        <details>
            <summary>{{ __('¿El alojamiento incluye correo empresarial?') }}</summary>
            <p>{{ __('El plan cubre el alojamiento del sitio y la conexión de dominio. Podés gestionar tus buzones por separado con Google Workspace.') }}</p>
        </details>
        <details>
            <summary>{{ __('¿Tengo que comprar un dominio para publicar?') }}</summary>
            <p>{{ __('Podés empezar con la dirección incluida en tu plan y conectar un dominio propio más adelante.') }}</p>
        </details>
        <details>
            <summary>{{ __('¿Dónde puedo gestionar mi suscripción?') }}</summary>
            <p>{{ __('Abrí el alojamiento desde el panel de tu sitio. Ahí vas a encontrar el estado del plan y las opciones para gestionarlo.') }}</p>
        </details>
        <p class="actions"><a class="text-link" href="{{ route('help') }}">{{ __('Ir al centro de ayuda') }}</a></p>
    </section>

    <section class="closing" aria-labelledby="closing-heading">
        <div class="shell closing-main">
            <div>
                <h2 id="closing-heading">{{ __('Tu web merece su propia dirección.') }}</h2>
                <p>{{ __('Elegí tu alojamiento, conectá el dominio de tu negocio y publicá tu sitio cuando esté listo.') }}</p>
                <div class="closing-actions">
                    <a class="button" href="{{ route('hosting.plans') }}">{{ __('Ver planes de hosting') }}</a>
                    <a class="closing-link" href="{{ route('storefront.search') }}">{{ __('Buscar dominios') }}</a>
                </div>
            </div>
            @include('closing-illustration')
        </div>
        <div class="closing-links">
            <div class="shell closing-topics" aria-label="{{ __('Opciones de Hostino') }}">
                <a href="{{ route('hosting.plans') }}">@include('nav-icon', ['icon' => 'server']) {{ __('Hosting administrado') }}</a>
                <a href="{{ route('domains') }}">@include('nav-icon', ['icon' => 'globe']) {{ __('Direcciones y dominios') }}</a>
                <a href="{{ route('dashboard') }}">@include('nav-icon', ['icon' => 'account']) {{ __('Mi cuenta') }}</a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('hostino-globe.js') }}?v={{ filemtime(public_path('hostino-globe.js')) }}" defer></script>
    <script src="{{ asset('hostino-comparison.js') }}?v={{ filemtime(public_path('hostino-comparison.js')) }}" defer></script>
@endpush
