@extends('console-layout')

@section('title', __('Tu pedido · Hostino'))

@section('content')
    <div class="storefront">
        <a class="text-link" href="{{ route('dashboard') }}">{{ __('Mi cuenta') }}</a>
        <h1>{{ $order->domain }}</h1>
        <section class="cart-summary">
            <h2>{{ match($order->status) {
                'paid' => __('Pago de prueba confirmado'),
                'expired' => __('La sesión de Stripe venció'),
                default => __('Esperando confirmación de Stripe'),
            } }}</h2>
            <p>{{ __('Pedido') }} {{ $order->getKey() }} · US${{ number_format($order->total_cents / 100, 2) }}</p>
            <p>Hosting {{ $order->interval === 'yearly' ? __('anual') : __('mensual') }} · US${{ number_format($order->hosting_cents / 100, 2) }} {{ __('por el primer período.') }}</p>
            <p>{{ __('Registro del dominio por un año · US$') }}{{ number_format($order->domain_cents / 100, 2) }}.</p>
            @if ($order->domain_expires_at)
                <p>{{ __('Vencimiento de prueba') }} {{ $order->domain_expires_at->format('d/m/Y') }}.</p>
                <p>{{ __('Fecha prevista de renovación') }} {{ $order->domain_expires_at->subDays(40)->format('d/m/Y') }}.</p>
                <p class="sandbox-note">{{ __('Este pedido de prueba no registra ni renueva dominios reales.') }}</p>
                @if ($order->isSandboxDomain() && $order->domainOwnerId() === (int) auth()->id())
                    <a class="button" href="{{ route('dashboard.domain', $order) }}">{{ __('Administrar dominio') }}</a>
                @endif
            @elseif ($order->status === 'pending')
                <a class="text-link" href="{{ route('storefront.order', $order) }}">{{ __('Actualizar el estado') }}</a>
            @endif
        </section>
    </div>
@endsection
