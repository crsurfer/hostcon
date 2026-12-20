<section class="comparison" id="hosting" aria-labelledby="comparison-heading" data-comparison>
    <div class="shell section">
        <div class="comparison-heading">
            <h2 id="comparison-heading">{{ __('Lo que necesitás para publicar') }}</h2>
        </div>
        <div class="comparison-controls">
            <nav class="comparison-nav" aria-label="{{ __('Comparar servicios') }}" data-comparison-nav>
                <a id="tab-alojamiento" href="#comparar-alojamiento">@include('nav-icon', ['icon' => 'server']) Hosting</a>
                <a id="tab-dominios" href="#comparar-dominios">@include('nav-icon', ['icon' => 'globe']) {{ __('Dominios') }}</a>
                <a id="tab-publicacion" href="#comparar-publicacion">@include('nav-icon', ['icon' => 'publish']) {{ __('Publicación') }}</a>
            </nav>
            <div class="slide-controls" hidden>
                <button type="button" data-step="-1" aria-label="{{ __('Servicio anterior') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 12H4m7-7-7 7 7 7"/></svg>
                </button>
                <button type="button" data-step="1" aria-label="{{ __('Servicio siguiente') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <div class="comparison-viewport" aria-live="polite">
            <div class="comparison-panel" id="comparar-alojamiento">
                <div class="comparison-intro">
                    <div><h3>{{ __('El mismo alojamiento, dos formas de pagar') }}</h3><p>{{ __('Ambos planes incluyen una dirección web y') }} @include('hosting-inclusions').</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'hosting'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'window']) <span>{{ __('Tu sitio') }}</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'server']) <span>Hostino</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'globe']) <span>{{ __('Dirección web') }}</span>
                        </div>
                    </div>
                </div>
                @include('plans', ['compact' => true])
            </div>

            <div class="comparison-panel" id="comparar-dominios">
                <div class="comparison-intro">
                    <div><h3>{{ __('Dos formas de darle dirección a tu sitio') }}</h3><p>{{ __('Publicá con la dirección incluida en tu plan o conectá el dominio de tu negocio.') }}</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'domains'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'globe']) <span>{{ __('Tu dirección') }}</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'link']) <span>{{ __('Conexión DNS') }}</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'window']) <span>{{ __('Tu sitio') }}</span>
                        </div>
                    </div>
                </div>
                <div class="comparison-options">
                    <article><h3>{{ __('Dirección incluida') }}</h3><p>{{ __('Publicá con la dirección de tu plan de hosting.') }}</p><a class="comparison-link" href="{{ route('domains') }}#direccion-incluida">{{ __('Ver dirección incluida') }}</a></article>
                    <article><h3>{{ __('Dominio propio') }}</h3><p>{{ __('Conectá el dominio que ya tenés desde el panel de tu sitio. El registro y la renovación se cobran por separado.') }}</p><a class="comparison-link" href="{{ route('domains') }}#dominio-propio">{{ __('Conectar mi dominio') }}</a></article>
                </div>
            </div>

            <div class="comparison-panel" id="comparar-publicacion">
                <div class="comparison-intro">
                    <div><h3>{{ __('De tu dominio a internet') }}</h3><p>{{ __('Elegí el alojamiento y revisá las opciones de dominio antes del checkout.') }}</p></div>
                    <div class="service-visual">
                        @include('service-illustration', ['service' => 'publish'])
                        <div class="comparison-flow">
                            @include('nav-icon', ['icon' => 'edit']) <span>{{ __('Editar') }}</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'server']) <span>{{ __('Activar') }}</span><b aria-hidden="true">→</b>
                            @include('nav-icon', ['icon' => 'publish']) <span>{{ __('Publicar') }}</span>
                        </div>
                    </div>
                </div>
                <div class="comparison-options">
                    <article><h3>{{ __('Crear y revisar') }}</h3><p>{{ __('Armá el contenido, editá tu sitio y revisá la vista previa.') }}</p><a class="comparison-link" href="{{ route('home') }}#crear-sitio">{{ __('Conocer el editor') }}</a></article>
                    <article><h3>{{ __('Elegir alojamiento') }}</h3><p>{{ __('Consultá los precios mensuales y anuales antes de contratar.') }}</p><a class="comparison-link" href="{{ route('hosting.plans') }}#planes">{{ __('Comparar planes') }}</a></article>
                </div>
            </div>
        </div>
    </div>
</section>
