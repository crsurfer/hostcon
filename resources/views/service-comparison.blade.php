<section class="comparison" id="hosting" aria-labelledby="comparison-heading" data-comparison>
    <div class="shell section">
        <div class="comparison-heading">
            <h2 id="comparison-heading">Lo que necesitás para publicar</h2>
        </div>
        <div class="comparison-controls">
            <nav class="comparison-nav" aria-label="Comparar servicios" data-comparison-nav>
                <a id="tab-alojamiento" href="#comparar-alojamiento">@include('nav-icon', ['icon' => 'server']) Hosting</a>
                <a id="tab-dominios" href="#comparar-dominios">@include('nav-icon', ['icon' => 'globe']) Dominios</a>
                <a id="tab-publicacion" href="#comparar-publicacion">@include('nav-icon', ['icon' => 'publish']) Publicación</a>
            </nav>
            <div class="slide-controls" hidden>
                <button type="button" data-step="-1" aria-label="Servicio anterior">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                </button>
                <button type="button" data-step="1" aria-label="Servicio siguiente">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <div class="comparison-viewport" aria-live="polite">
            <div class="comparison-panel" id="comparar-alojamiento">
                <div class="comparison-intro">
                    <div><h3>El mismo alojamiento, dos formas de pagar</h3><p>Los dos planes incluyen alojamiento para un sitio y una dirección web. Elegí entre cobro mensual o anual.</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'hosting'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'window']) <span>Tu sitio</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'server']) <span>Hostino</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'globe']) <span>Dirección web</span>
                        </div>
                    </div>
                </div>
                <div class="comparison-options">
                    <article>
                        <h3>Mensual</h3>
                        <p class="comparison-price">US${{ number_format(config('hostcon.monthly') / 100, 2, '.', '') }} <small>al mes</small></p>
                        <p>Cobro y renovación cada mes.</p>
                        <a class="comparison-link" href="{{ route('hosting.plans') }}#planes">Ver plan mensual</a>
                    </article>
                    <article>
                        <h3>Anual</h3>
                        <p class="comparison-price">US${{ number_format(config('hostcon.first_year') / 100, 2, '.', '') }} <small>el primer año</small></p>
                        <p>Renueva por US${{ number_format(config('hostcon.yearly') / 100, 2, '.', '') }} al año.</p>
                        <a class="comparison-link" href="{{ route('hosting.plans') }}#planes">Ver plan anual</a>
                    </article>
                </div>
            </div>

            <div class="comparison-panel" id="comparar-dominios">
                <div class="comparison-intro">
                    <div><h3>Dos formas de darle dirección a tu sitio</h3><p>Publicá con la dirección incluida en tu plan o conectá el dominio de tu negocio.</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'domains'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'globe']) <span>Tu dirección</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'link']) <span>Conexión DNS</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'window']) <span>Tu sitio</span>
                        </div>
                    </div>
                </div>
                <div class="comparison-options">
                    <article><h3>Dirección incluida</h3><p>Publicá con la dirección de tu plan de hosting.</p><a class="comparison-link" href="{{ route('domains') }}#direccion-incluida">Ver dirección incluida</a></article>
                    <article><h3>Dominio propio</h3><p>Conectá el dominio que ya tenés desde el panel de tu sitio. El registro y la renovación se cobran por separado.</p><a class="comparison-link" href="{{ route('domains') }}#dominio-propio">Conectar mi dominio</a></article>
                </div>
            </div>

            <div class="comparison-panel" id="comparar-publicacion">
                <div class="comparison-intro">
                    <div><h3>Del editor a internet</h3><p>Prepará el sitio en EpicStudio y activá el alojamiento en Hostino cuando esté listo para publicar.</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'publish'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'edit']) <span>Editar</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'server']) <span>Activar</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'publish']) <span>Publicar</span>
                        </div>
                    </div>
                </div>
                <div class="comparison-options">
                    <article><h3>Crear y revisar</h3><p>Armá el contenido, editá tu sitio y revisá la vista previa.</p><a class="comparison-link" href="{{ route('home') }}#crear-sitio">Conocer el editor</a></article>
                    <article><h3>Activar alojamiento</h3><p>Iniciá la publicación desde tu sitio para elegir un plan con Hostino.</p><a class="comparison-link" href="{{ route('epic') }}#activar">Ver cómo activar</a></article>
                </div>
            </div>
        </div>
    </div>
</section>
