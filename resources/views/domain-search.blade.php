<form @class(["domain-search-form", "shell" => ! ($hero ?? false)]) action="{{ route('storefront.search') }}" role="search">
    <label class="visually-hidden" for="domain-search-query">{{ __('Nombre de dominio') }}</label>
    @include('nav-icon', ['icon' => 'search'])
    <input id="domain-search-query" name="q" type="search" required maxlength="100" autocapitalize="none" spellcheck="false" placeholder="{{ ($hero ?? false) ? __('tudominio.com') : __('Buscá tu dominio, por ejemplo tunegocio.com') }}" value="{{ $search ?? '' }}">
    <button class="button" type="submit">{{ __('Buscar dominios') }}</button>
</form>
