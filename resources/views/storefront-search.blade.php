@extends('layout')

@section('title', 'Buscador de dominios · Hostino')

@section('content')
    <div class="storefront">
        <h1>{{ $search && ! $message ? 'Dominios para '.$search : 'Encontrá tu dominio' }}</h1>
        @if (! $registrar && config('hostcon.storefront_qa'))
            <p class="sandbox-note">Catálogo de prueba. La disponibilidad y los precios son ilustrativos.</p>
        @endif
        @if ($message || $errors->any())
            <p role="alert">{{ $message ?: $errors->first() }}</p>
        @elseif (! $domains)
            <p class="lead">Ingresá el nombre de tu negocio o un dominio completo en el buscador.</p>
        @else
            @php($featured = array_shift($domains))
            <section class="domain-featured" aria-label="Resultado exacto">
                <div>
                    <span class="domain-label">Tu búsqueda</span>
                    <h2>{{ $featured['name'] }}</h2>
                </div>
                @include('storefront-domain-choice', ['entry' => $featured])
            </section>
            <h2 class="storefront-subheading">Otras extensiones</h2>
            <ul class="domain-results">
                @foreach ($domains as $entry)
                    <li><strong>{{ $entry['name'] }}</strong>@include('storefront-domain-choice')</li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
