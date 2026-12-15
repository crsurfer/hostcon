@extends('layout')

@section('main-class', 'marketing')

@section('content')
    <section class="hero">
        <div class="shell hero-grid">
            <div>
                <h1>Todo empieza con <br>tu dirección web.</h1>
                <p class="lead">Encontrá un dominio para tu negocio y elegí el alojamiento desde Hostino.</p>
                <div class="actions">
                    <a href="{{ route('storefront.search') }}" class="button">Buscar dominios</a>
                    <a href="#hosting" class="text-link">Comparar planes de hosting</a>
                </div>
            </div>
            @include('hosting-illustration')
        </div>
        <aside class="shell hero-offer" aria-labelledby="hero-builder-heading">
            @include('nav-icon', ['icon' => 'window'])
            <div>
                <h2 id="hero-builder-heading">¿Ya tenés un dominio?</h2>
                <p>Consultá las opciones para usar el nombre que tus clientes ya conocen.</p>
            </div>
            <a class="text-link" href="{{ route('domains') }}#dominio-propio">Ver cómo conectarlo</a>
        </aside>
    </section>

    <section class="network-section" aria-labelledby="network-heading">
        <div class="shell network-shell">
            <div class="network-intro">
                <h2 id="network-heading">Tu sitio está donde te busquen.</h2>
                <p class="lead">Conectá el nombre de tu negocio, activá el alojamiento y compartí una dirección propia.</p>
            </div>
            <figure class="globe-stage">
                <canvas id="hostino-globe" width="720" height="470" aria-hidden="true"></canvas>
            </figure>
            <div class="network-benefits">
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'globe'])</span><h3>Tu nombre en internet</h3><p>Usá la dirección incluida con el plan o conectá el dominio que ya pertenece a tu negocio.</p><a href="{{ route('domains') }}">Ver dominios</a></article>
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'server'])</span><h3>Tu web en línea</h3><p>Elegí un período de pago y activá el alojamiento desde el panel de tu sitio.</p><a href="{{ route('hosting.plans') }}">Comparar planes</a></article>
                <article><span class="benefit-icon">@include('nav-icon', ['icon' => 'publish'])</span><h3>Tu sitio, paso a paso</h3><p>Revisá cómo funcionan el dominio, el alojamiento y el correo de tu negocio.</p><a href="{{ route('help') }}">Ver la guía</a></article>
            </div>
        </div>
    </section>

    <nav class="quick-links" aria-label="Productos y ayuda">
        <div class="shell quick-links-grid">
            <a href="{{ route('domains') }}"><strong>Dominios</strong><span>Explorar direcciones</span></a>
            <a href="#crear-sitio"><strong>Contratar en Hostino</strong><span>Conocer los pasos</span></a>
            <a href="{{ route('hosting.plans') }}"><strong>Hosting web</strong><span>Ver qué incluye</span></a>
        </div>
    </nav>

    <section class="shell section builder-grid" id="crear-sitio" aria-labelledby="builder-heading">
        <div>
            <h2 id="builder-heading">Del nombre al alojamiento</h2>
            <p class="lead">Elegí un dominio y revisá el precio de tu plan antes de pasar al checkout.</p>
            <div class="actions"><a class="button" href="{{ route('storefront.search') }}">Buscar mi dominio</a></div>
        </div>
        <ol class="builder-steps">
            <li><strong>Buscá el nombre.</strong><p>Compará el dominio exacto con otras extensiones.</p></li>
            <li><strong>Elegí el hosting.</strong><p>Revisá el precio del primer período y de renovación.</p></li>
            <li><strong>Revisá el pedido.</strong><p>Entrá a tu cuenta de Hostino y completá el checkout.</p></li>
        </ol>
    </section>

    <section class="domain-band" id="ejemplos" aria-labelledby="examples-heading">
        <div class="shell section">
            <h2 id="examples-heading">Empezá por lo que querés mostrar</h2>
            <dl class="feature-grid">
                <div><dt>Servicios profesionales</dt><dd>Explicá qué hacés, en qué zonas trabajás y cómo pedirte una cotización.</dd></div>
                <div><dt>Negocios locales</dt><dd>Mostrá tus horarios, ubicación y productos destacados para orientar a tus clientes.</dd></div>
                <div><dt>Portafolios</dt><dd>Presentá tus proyectos, contá cómo trabajás y dejá una forma clara de contactarte.</dd></div>
            </dl>
            <a class="text-link" href="{{ route('storefront.search') }}">Elegir un nombre para mi negocio</a>
        </div>
    </section>

    @include('service-comparison')

    <section class="domain-band" id="dominios" aria-labelledby="domains-heading">
        <div class="shell section domain-grid">
            <div>
                <h2 id="domains-heading">Una dirección para tu sitio</h2>
                <p class="lead">Elegí la dirección incluida con tu plan o usá el dominio que ya tiene tu negocio.</p>
                <p class="actions"><a class="text-link" href="{{ route('domains') }}">Ver opciones de dominio</a></p>
            </div>
            <dl class="domain-options">
                <div><dt>Dirección incluida</dt><dd>Podés publicar con la dirección web que viene con tu plan de hosting.</dd></div>
                <div><dt>Dominio propio</dt><dd>Si ya tenés un dominio, conectalo desde el panel de tu sitio. El registro y la renovación de un dominio propio tienen su propio costo.</dd></div>
            </dl>
        </div>
    </section>

    <section class="shell section services-grid" aria-labelledby="services-heading">
        <div>
            <h2 id="services-heading">Tu sitio, tu dominio y tu correo</h2>
        </div>
        <div class="service-links">
            <a href="{{ route('hosting.plans') }}"><strong>Alojamiento administrado</strong><span>Revisá qué incluye cada plan y cómo se renueva.</span></a>
            <a href="{{ route('domains') }}#dominio-propio"><strong>Conexión de dominio</strong><span>Usá la dirección que tus clientes ya conocen.</span></a>
            <a href="{{ route('help') }}#correo"><strong>Correo de tu negocio</strong><span>Conservá tus buzones al conectar la web.</span></a>
        </div>
    </section>

    <section class="shell section faq" aria-labelledby="faq-heading">
        <h2 id="faq-heading">Preguntas frecuentes</h2>
        <details>
            <summary>¿El alojamiento incluye correo empresarial?</summary>
            <p>El plan cubre el alojamiento del sitio y la conexión de dominio. Podés gestionar tus buzones por separado con Google Workspace.</p>
        </details>
        <details>
            <summary>¿Tengo que comprar un dominio para publicar?</summary>
            <p>Podés empezar con la dirección incluida en tu plan y conectar un dominio propio más adelante.</p>
        </details>
        <details>
            <summary>¿Dónde puedo gestionar mi suscripción?</summary>
            <p>Abrí el alojamiento desde el panel de tu sitio. Ahí vas a encontrar el estado del plan y las opciones para gestionarlo.</p>
        </details>
        <p class="actions"><a class="text-link" href="{{ route('help') }}">Ir al centro de ayuda</a></p>
    </section>

    <section class="closing" aria-labelledby="closing-heading">
        <div class="shell closing-main">
            <div>
                <h2 id="closing-heading">Tu web merece su propia dirección.</h2>
                <p>Elegí tu alojamiento, conectá el dominio de tu negocio y publicá tu sitio cuando esté listo.</p>
                <div class="closing-actions">
                    <a class="button" href="{{ route('hosting.plans') }}">Ver planes de hosting</a>
                    <a class="closing-link" href="{{ route('storefront.search') }}">Buscar dominios</a>
                </div>
            </div>
            @include('closing-illustration')
        </div>
        <div class="closing-links">
            <div class="shell closing-topics" aria-label="Opciones de Hostino">
                <a href="{{ route('hosting.plans') }}">@include('nav-icon', ['icon' => 'server']) Hosting administrado</a>
                <a href="{{ route('domains') }}">@include('nav-icon', ['icon' => 'globe']) Direcciones y dominios</a>
                <a href="{{ route('dashboard') }}">@include('nav-icon', ['icon' => 'account']) Mi cuenta</a>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('hostino-globe.js') }}?v={{ filemtime(public_path('hostino-globe.js')) }}" defer></script>
    <script src="{{ asset('hostino-comparison.js') }}?v={{ filemtime(public_path('hostino-comparison.js')) }}" defer></script>
@endpush
