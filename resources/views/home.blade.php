@extends('layout')

@section('main-class', 'marketing')

@section('content')
    <section class="hero">
        <div class="shell hero-grid">
            <div>
                <p class="eyebrow"><span aria-hidden="true"></span> Dominios y alojamiento</p>
                <h1>Todo empieza con <em>tu dirección web.</em></h1>
                <p class="lead">Elegí cómo te van a encontrar. Podés empezar con una dirección incluida en tu alojamiento, conectar el dominio de tu negocio o consultar el registro de uno nuevo desde tu sitio.</p>
                <div class="actions">
                    <a href="{{ route('domains') }}" class="button">Explorar dominios <span aria-hidden="true">→</span></a>
                    <a href="#hosting" class="text-link">Comparar planes de hosting</a>
                </div>
            </div>
            <div class="hero-aside hero-instrument">
                <aside class="hero-offer" aria-labelledby="hero-builder-heading">
                    <p class="eyebrow">Sitios web</p>
                    <h2 id="hero-builder-heading">¿Todavía no tenés una web?</h2>
                    <p>Empezá con una descripción de tu negocio y editá el resultado con EpicStudio.</p>
                    <a class="text-link" href="#crear-sitio">Ver cómo crear tu sitio <span aria-hidden="true">→</span></a>
                </aside>
                <div class="network" aria-hidden="true">
                    <span class="network-label">DE TU IDEA A INTERNET</span>
                    <div class="network-track">
                        <div class="network-wire"><span></span></div>
                        <div><span class="network-node">01</span><strong>Tu nombre</strong></div>
                        <div class="network-core"><span class="network-node">02</span><strong>Hostino</strong></div>
                        <div><span class="network-node">03</span><strong>Tu sitio en línea</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="network-section" aria-labelledby="network-heading">
        <div class="shell network-shell">
            <div class="network-intro">
                <p class="eyebrow"><span aria-hidden="true"></span> De tu dominio a la web</p>
                <h2 id="network-heading">Tu sitio está donde te busquen.</h2>
                <p class="lead">Conectá el nombre de tu negocio, activá el alojamiento y compartí una dirección propia.</p>
            </div>
            <figure class="globe-stage">
                <canvas id="hostino-globe" width="720" height="470" aria-hidden="true"></canvas>
            </figure>
            <div class="network-benefits">
                <article><span class="benefit-icon" aria-hidden="true">⊕</span><h3>Tu nombre en internet</h3><p>Usá la dirección incluida con el plan o conectá el dominio que ya pertenece a tu negocio.</p><a href="{{ route('domains') }}">Ver dominios →</a></article>
                <article><span class="benefit-icon" aria-hidden="true">⌁</span><h3>Tu web en línea</h3><p>Elegí un período de pago y activá el alojamiento desde el panel de tu sitio.</p><a href="{{ route('hosting.plans') }}">Comparar planes →</a></article>
                <article><span class="benefit-icon" aria-hidden="true">↗</span><h3>Tu sitio, paso a paso</h3><p>Revisá cómo preparar, conectar y publicar el sitio con la integración de EpicStudio.</p><a href="{{ route('epic') }}">Ver la integración →</a></article>
            </div>
        </div>
    </section>

    <nav class="quick-links" aria-label="Productos y ayuda">
        <div class="shell quick-links-grid">
            <a href="{{ route('domains') }}"><strong>Dominios</strong><span>Explorar direcciones <b aria-hidden="true">→</b></span></a>
            <a href="#crear-sitio"><strong>Crear un sitio</strong><span>Conocer el flujo <b aria-hidden="true">→</b></span></a>
            <a href="{{ route('hosting.plans') }}"><strong>Hosting web</strong><span>Ver qué incluye <b aria-hidden="true">→</b></span></a>
        </div>
    </nav>

    <section class="shell section builder-grid" id="crear-sitio" aria-labelledby="builder-heading">
        <div>
            <p class="eyebrow"><span aria-hidden="true"></span> Creación de sitios</p>
            <h2 id="builder-heading">Creá la web de tu negocio y publicala cuando esté lista</h2>
            <p class="lead">Contá qué hacés, revisá la primera versión y ajustá el contenido en el editor de EpicStudio. Cuando esté lista, contratá el alojamiento desde el panel.</p>
            <div class="actions"><a class="button" href="{{ route('epic') }}">Conocer el editor y la integración <span aria-hidden="true">→</span></a></div>
        </div>
        <ol class="builder-steps">
            <li><strong>Contá qué ofrecés.</strong><p>Definí qué querés mostrar y qué querés que hagan tus visitantes.</p></li>
            <li><strong>Ajustá tu sitio.</strong><p>Revisá el contenido y editá los detalles antes de compartirlo.</p></li>
            <li><strong>Elegí cómo publicarlo.</strong><p>Activá el hosting y usá una dirección incluida o un dominio propio.</p></li>
        </ol>
    </section>

    <section class="domain-band" id="ejemplos" aria-labelledby="examples-heading">
        <div class="shell section">
            <p class="eyebrow"><span aria-hidden="true"></span> Ideas para tu página</p>
            <h2 id="examples-heading">Empezá por lo que querés mostrar</h2>
            <dl class="feature-grid">
                <div><dt>Servicios profesionales</dt><dd>Explicá qué hacés, en qué zonas trabajás y cómo pedirte una cotización.</dd></div>
                <div><dt>Negocios locales</dt><dd>Mostrá tus horarios, ubicación y productos destacados para orientar a tus clientes.</dd></div>
                <div><dt>Portafolios</dt><dd>Presentá tus proyectos, contá cómo trabajás y dejá una forma clara de contactarte.</dd></div>
            </dl>
            <a class="text-link" href="{{ route('epic') }}">Ver cómo crear tu página <span aria-hidden="true">→</span></a>
        </div>
    </section>

    @include('service-comparison')

    <section class="domain-band" id="dominios" aria-labelledby="domains-heading">
        <div class="shell section domain-grid">
            <div>
                <p class="eyebrow"><span aria-hidden="true"></span> Dominios</p>
                <h2 id="domains-heading">Una dirección para tu sitio</h2>
                <p class="lead">Elegí la dirección incluida con tu plan o usá el dominio que ya tiene tu negocio.</p>
                <p class="actions"><a class="text-link" href="{{ route('domains') }}">Ver opciones de dominio <span aria-hidden="true">→</span></a></p>
            </div>
            <dl class="domain-options">
                <div><dt>Dirección incluida</dt><dd>Podés publicar con la dirección web que viene con tu plan de hosting.</dd></div>
                <div><dt>Dominio propio</dt><dd>Si ya tenés un dominio, conectalo desde el panel de tu sitio. El registro y la renovación de un dominio propio tienen su propio costo.</dd></div>
            </dl>
        </div>
    </section>

    <section class="shell section services-grid" aria-labelledby="services-heading">
        <div>
            <p class="eyebrow"><span aria-hidden="true"></span> Gestioná tu presencia web</p>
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
        <p class="actions"><a class="text-link" href="{{ route('help') }}">Ir al centro de ayuda <span aria-hidden="true">→</span></a></p>
    </section>

    <section class="shell closing" aria-labelledby="closing-heading">
        <div class="closing-main">
            <div>
                <h2 id="closing-heading">Tu web merece su propia dirección.</h2>
                <p>Elegí tu alojamiento, conectá el dominio de tu negocio y publicá tu sitio cuando esté listo.</p>
            </div>
            <div class="closing-actions">
                <a class="button" href="{{ route('hosting.plans') }}">Ver planes de hosting <span aria-hidden="true">→</span></a>
                <a class="closing-link" href="{{ route('epic') }}#activar">Cómo publicar</a>
            </div>
        </div>
        <div class="closing-topics" aria-label="Opciones de Hostino">
            <a href="{{ route('hosting.plans') }}">@include('nav-icon', ['icon' => 'server']) Hosting administrado</a>
            <a href="{{ route('domains') }}">@include('nav-icon', ['icon' => 'globe']) Direcciones y dominios</a>
            <a href="{{ route('epic') }}">@include('nav-icon', ['icon' => 'window']) Integración con EpicStudio</a>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('hostino-globe.js') }}?v={{ filemtime(public_path('hostino-globe.js')) }}" defer></script>
    <script src="{{ asset('hostino-comparison.js') }}?v={{ filemtime(public_path('hostino-comparison.js')) }}" defer></script>
@endpush
