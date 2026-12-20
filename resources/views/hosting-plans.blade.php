@extends('layout')

@section('title', __('Hosting web y planes | Hostino'))
@section('description', __('Compará los planes mensual y anual de Hostino y elegí cómo publicar tu sitio.'))

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> {{ __('Hosting web') }}</p>
    <h1>{{ __('Alojamiento para publicar tu sitio') }}</h1>
    <p class="lead">{{ __('Elegí entre un pago mensual y un pago anual. Los dos planes alojan un sitio e incluyen una dirección web para publicarlo.') }}</p>
    <div class="actions">
        <a class="button" href="#planes">{{ __('Comparar planes') }} <span aria-hidden="true">↓</span></a>
        <a class="text-link" href="{{ route('storefront.search') }}">{{ __('Empezar con un dominio') }}</a>
    </div>

    <section class="section compact-section" id="planes" aria-labelledby="plans-heading">
        <h2 id="plans-heading">{{ __('Planes y renovaciones') }}</h2>
        @include('plans')
        <a class="text-link" href="{{ route('storefront.search') }}">{{ __('Elegí el dominio para tu plan') }} <span aria-hidden="true">→</span></a>
    </section>

    <section class="section compact-section" aria-labelledby="included-heading">
        <h2 id="included-heading">{{ __('Qué incluye cada plan') }}</h2>
        <dl class="feature-grid">
            <div><dt>{{ __('Alojamiento administrado') }}</dt><dd>@include('hosting-inclusions').</dd></div>
            <div><dt>{{ __('Una dirección web') }}</dt><dd>{{ __('Usá la dirección incluida o conectá tu dominio. El registro y la renovación del dominio se pagan por separado.') }}</dd></div>
            <div><dt>{{ __('Gestión de tu suscripción') }}</dt><dd>{{ __('Consultá el estado del alojamiento y administrá el plan desde el panel.') }}</dd></div>
        </dl>
        <a class="text-link" href="{{ route('help') }}#facturacion">{{ __('Preguntas sobre facturación') }} <span aria-hidden="true">→</span></a>
    </section>
@endsection
