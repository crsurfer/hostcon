@extends('trust-layout')

@section('trust-title', __('Uso de marca'))

@section('trust-body')
    <p class="lead">{{ __('Cómo mencionar a Hostino y describir su relación con tu propio negocio.') }}</p>
    <section>
        <h2>{{ __('Referencias a Hostino') }}</h2>
        <p>{{ __('Podés usar el nombre Hostino para identificar el servicio que usás o enlazar a') }} <a href="{{ route('home') }}">hostino.co</a>{{ __('. Evitá usar la marca de una manera que sugiera que tu producto está operado, certificado o respaldado por Hostino sin autorización.') }}</p>
    </section>
    <section>
        <h2>{{ __('Logotipo y materiales') }}</h2>
        <p>{{ __('Solicitá autorización antes de usar el logotipo o los materiales visuales de Hostino en campañas, aplicaciones o productos. Cuando describas la integración, podés enlazar a la') }} <a href="{{ route('epic') }}">{{ __('página de Hostino y EpicStudio') }}</a>.</p>
    </section>
    <section>
        <h2>{{ __('Marcas de terceros') }}</h2>
        <p>{{ __('Las marcas de los servicios que Hostino menciona pertenecen a sus respectivos titulares. Consultá las condiciones de cada titular si necesitás usar su marca.') }}</p>
    </section>
@endsection
