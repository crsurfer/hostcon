@extends('console-layout')

@section('title', __('Activá el hosting · Hostino'))

@section('content')
    @if ($sites->count()>1)
        <form method="POST" action="{{ route('hosting.select') }}" class="dns-actions">
            @csrf
            <select name="site_id" aria-label="{{ __('Sitio') }}">@foreach($sites as $item)<option value="{{ $item->id }}" @selected($item->is($site))>{{ $item->name }}</option>@endforeach</select>
            <button class="dns-secondary">{{ __('Cambiar sitio') }}</button>
        </form>
    @endif
    @if(session('linked'))<p role="status">{{ __('Vinculamos tu plan. Epic Studio recibirá la actualización en unos minutos.') }}</p>@endif
    <h1>{{ __('Hosting para') }} {{ $site->name }}</h1>
    <p>{{ __('Dirección incluida') }} <strong>{{ $site->hostname }}</strong></p>
    @if($site->hasPaidHosting())<a class="dns-secondary" href="{{ route('hosting.files') }}">{{ __('Archivos') }} →</a>@endif
    @if($availableOrders->isNotEmpty())
        <form class="dm-section" method="POST" action="{{ route('hosting.link') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->id }}">
            <h2>{{ __('Usar un plan que ya pagaste') }}</h2>
            <p>{{ __('Vinculá el hosting a este sitio sin volver a pagar. El DNS se configura por separado.') }}</p>
            <div class="dns-actions">
                <select name="order" aria-label="{{ __('Pedido') }}">@foreach($availableOrders as $order)<option value="{{ $order->id }}">{{ $order->domain }}</option>@endforeach</select>
                <button class="button">{{ __('Vincular plan') }}</button>
            </div>
        </form>
    @endif
    @if ($simulated)
        <p role="status">{{ __('Modo de prueba. El checkout simulado no genera cargos.') }}</p>
    @elseif ($sandbox)
        <p role="status">{{ __('Stripe Sandbox. Usá una tarjeta de prueba. Esta sesión no genera cargos reales.') }}</p>
    @endif
    @if ($site->status === 'active' || ($site->stripe_subscription_id !== null && $site->status === 'inactive'))
        <p role="status">{{ $site->status === 'active' ? __('Tu alojamiento está activo.') : __('Tu alojamiento requiere atención.') }}</p>
        <p>@include('hosting-inclusions').</p>
        <form method="POST" action="{{ route('hosting.manage') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <button class="button" type="submit">{{ $simulated && $site->stripe_subscription_id === null ? __('Cancelar alojamiento de prueba') : __('Gestionar suscripción') }}</button>
        </form>
        <p><a href="{{ route('dashboard.domains') }}">{{ __('Gestionar dominios') }}</a></p>
    @else
        @if ($site->status === 'pending')
            <p role="status">{{ __('Si ya pagaste, volvé a cargar esta página después de recibir la confirmación.') }}</p>
        @endif
        @if (! $checkoutAvailable)
            <p role="status">{{ __('El checkout todavía no está habilitado en este entorno.') }}</p>
        @endif
        <form id="hosting-payment" method="POST" action="{{ route('hosting.checkout') }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
        </form>
        @include('plans')
    @endif
    <p><a href="{{ rtrim(config('hostcon.mysite_url'), '/') . '/sites/' . $site->getKey() }}">{{ __('Volver a tu sitio en EpicStudio') }}</a></p>
@endsection
