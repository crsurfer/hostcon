<form class="shell header-domain-search" action="{{ route('storefront.search') }}" role="search" aria-label="Buscar dominios">
    <label class="visually-hidden" for="header-domain-query">Nombre de dominio</label>
    @include('nav-icon', ['icon' => 'search'])
    <input id="header-domain-query" name="q" type="search" required maxlength="100" autocapitalize="none" spellcheck="false" placeholder="Buscá tu dominio, por ejemplo tunegocio.com" value="{{ $search ?? '' }}">
    <button class="button" type="submit">Buscar dominios</button>
</form>
