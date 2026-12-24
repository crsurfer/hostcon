@extends('layout')

@section('title', __('Buscador de dominios · Hostino'))

@section('content')
    <div class="storefront search-results">
        <h1>{{ $search && ! $message ? __('Dominios para :domain', ['domain' => $search]) : __('Encontrá tu dominio') }}</h1>
        @if ($registrar)
            <p class="sandbox-note">{{ __('Modo de prueba. No se harán cargos ni se registrarán dominios reales.') }}</p>
        @elseif (config('hostcon.storefront_qa'))
            <p class="sandbox-note">{{ __('Catálogo de prueba. La disponibilidad y los precios son ilustrativos.') }}</p>
        @endif
        @if ($message || $errors->any())
            <p role="alert">{{ __($message ?: $errors->first()) }}</p>
        @elseif (! $domains)
            <p class="lead">{{ __('Ingresá el nombre de tu negocio o un dominio completo en el buscador.') }}</p>
        @else
            @php($featured = array_shift($domains))
            <section class="domain-featured" aria-label="{{ __('Resultado exacto') }}">
                <div>
                    <span class="domain-label">{{ __('Tu búsqueda') }}</span>
                    <h2>{{ $featured['name'] }}</h2>
                </div>
                @include('storefront-domain-choice', ['entry' => $featured])
            </section>
            <h2 class="storefront-subheading">{{ __('Otras extensiones') }}</h2>
            <ul class="domain-results">
                @foreach ($domains as $entry)
                    <li><strong>{{ $entry['name'] }}</strong>@include('storefront-domain-choice')</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
