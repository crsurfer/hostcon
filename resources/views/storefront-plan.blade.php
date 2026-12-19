@extends('layout')

@section('title', 'Elegí tu hosting · Hostino')

@section('content')
    <div class="storefront">
        <a class="text-link" href="{{ route('storefront.search', ['q' => $cart['name']]) }}">Cambiar dominio</a>
        <h1>Elegí el hosting para {{ $cart['name'] }}</h1>
        <p class="lead">Los dos planes incluyen lo mismo. Elegí cómo pagar el hosting de tu sitio.</p>
        <form id="hosting-payment" method="POST" action="{{ route('storefront.choose-plan') }}">
            @csrf
        </form>
        @include('plans', ['monthlyAvailable' => true, 'yearlyAvailable' => true])
        <p class="domain-cost">El registro de <strong>{{ $cart['name'] }}</strong> se suma por separado al pedido.</p>
    </div>
@endsection
