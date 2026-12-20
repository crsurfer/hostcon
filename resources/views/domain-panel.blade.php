@extends('console-layout')

@section('title', $order->domain.__(' · Dominios · Hostino'))
@section('main-class', 'domain-workspace')

@section('content')
    @php
        $tabs = ['domain' => ['globe',__('Dominio')], 'products' => ['grid',__('Productos')], 'access' => ['account',__('Accesos y transferencias')], 'dns' => ['server',__('DNS avanzado')]];
        $endpoint = route('dashboard.domain.update', [$order, $tab]);
        $owner = $role === 'owner';
        $buyer = (int) $order->user_id === (int) auth()->id();
    @endphp
    <header class="dm-heading">
        <h1>{{ $order->domain }}</h1>
        <span class="dm-badge">{{ __('Prueba') }}</span>
    </header>

    @if (session('domain_status'))
        <p class="dns-notice" role="status">{{ __(session('domain_status')) }}</p>
    @endif
    @if ($errors->any())
        <p class="dns-notice" role="alert">{{ __($errors->first()) }}</p>
    @endif
    @switch($tab)
        @case('domain') @include('domain-overview') @break
        @case('products') @include('domain-products') @break
        @case('access') @include('domain-access') @break
        @case('dns') @include('domain-dns') @break
    @endswitch
@endsection
