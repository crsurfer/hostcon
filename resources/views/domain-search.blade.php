<section class="domain-search-section" aria-label="Buscador de dominios">
    <form class="shell domain-search-form" action="{{ route('storefront.search') }}" role="search">
        <label class="visually-hidden" for="domain-search-query">Nombre de dominio</label>
        @include('nav-icon', ['icon' => 'search'])
        <input id="domain-search-query" name="q" type="search" required maxlength="100" autocapitalize="none" spellcheck="false" placeholder="Buscá tu dominio, por ejemplo tunegocio.com" value="{{ $search ?? '' }}">
        <button class="button" type="submit">Buscar dominios</button>
    </form>
</section>
