<section class="domain-search-section" aria-label="{{ __('Buscador de dominios') }}">
    <form class="shell domain-search-form" action="{{ route('storefront.search') }}" role="search">
        <label class="visually-hidden" for="domain-search-query">{{ __('Nombre de dominio') }}</label>
        @include('nav-icon', ['icon' => 'search'])
        <input id="domain-search-query" name="q" type="search" required maxlength="100" autocapitalize="none" spellcheck="false" placeholder="{{ __('Buscá tu dominio, por ejemplo tunegocio.com') }}" value="{{ $search ?? '' }}">
        <button class="button" type="submit">{{ __('Buscar dominios') }}</button>
    </form>
</section>
