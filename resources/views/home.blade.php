@extends('layout')

@section('content')
    <h1>Hosting para tu sitio web</h1>
    <p>Publicá tu sitio de EpicStudio con la dirección incluida o conectá un dominio propio.</p>
    @include('plans')
    <a href="{{ rtrim(config('hostcon.mysite_url'), '/') }}" class="button">Ir a EpicStudio</a>
@endsection
