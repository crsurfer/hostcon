@extends('layout')

@section('title', 'Hostino y EpicStudio | Alojamiento para tu sitio')
@section('description', 'Cómo publicar un sitio de EpicStudio con el servicio de alojamiento de Hostino.')

@section('content')
    <p class="eyebrow"><span aria-hidden="true"></span> Alianza con EpicStudio</p>
    <h1>De tu editor a la web</h1>
    <p class="lead">Con EpicStudio creás y editás tu sitio. Con Hostino contratás el alojamiento para publicarlo con la dirección incluida o con tu propio dominio.</p>
    <div class="actions">
        <a href="{{ config('hostcon.mysite_url') }}" class="button">Ir a EpicStudio <span aria-hidden="true">→</span></a>
        <a href="{{ route('home') }}#hosting" class="text-link">Comparar planes</a>
    </div>

    <section class="section compact-section" id="activar" aria-labelledby="activate-heading">
        <h2 id="activate-heading">Cómo activar tu alojamiento</h2>
        <ol class="steps">
            <li><strong>Abrí el sitio que querés publicar.</strong><p>Entrá a tu cuenta de EpicStudio y abrí el panel del sitio.</p></li>
            <li><strong>Elegí el plan de hosting.</strong><p>Al iniciar la publicación, EpicStudio te lleva a Hostino con el sitio seleccionado.</p></li>
            <li><strong>Publicá con tu dirección.</strong><p>Tras confirmar el alojamiento, podés publicar con la dirección incluida o conectar un dominio que ya tengas.</p></li>
        </ol>
    </section>
@endsection
