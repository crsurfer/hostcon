@extends('layout')

@section('title', 'Elegí tu hosting · Hostino')

@section('content')
    <div class="storefront">
        <a class="text-link" href="{{ route('storefront.search', ['q' => $cart['name']]) }}">Cambiar dominio</a>
        <h1>Elegí el hosting para {{ $cart['name'] }}</h1>
        <p class="lead">Un sitio por plan. Elegí cómo querés pagar el alojamiento.</p>
        <div class="plans">
            @foreach (['monthly' => ['Mensual', 'monthly', 'cada mes'], 'yearly' => ['Anual', 'first_year', 'el primer año']] as $key => [$label, $price, $period])
                <article class="plan">
                    <h2>{{ $label }}</h2>
                    <p class="price">US${{ number_format(config('hostcon.'.$price) / 100, 2) }} <span>{{ $period }}</span></p>
                    @if($key === 'yearly')<p>Renueva por US${{ number_format(config('hostcon.yearly') / 100, 2) }} al año.</p>@endif
                    <form method="POST" action="{{ route('storefront.choose-plan') }}">
                        @csrf
                        <input type="hidden" name="interval" value="{{ $key }}">
                        <button class="button" type="submit">Elegir {{ strtolower($label) }}</button>
                    </form>
                </article>
            @endforeach
        </div>
    </div>
@endsection
