@extends('console-layout')

@section('title', $order->domain.' · Dominios · Hostino')
@section('main-class', 'domain-workspace')

@section('content')
    @php
        $tabs = ['domain' => ['globe','Dominio'], 'products' => ['grid','Productos'], 'access' => ['account','Accesos y transferencias'], 'dns' => ['server','DNS avanzado']];
        $endpoint = route('dashboard.domain.update', [$order, $tab]);
        $owner = $role === 'owner';
        $buyer = (int) $order->user_id === (int) auth()->id();
    @endphp
    <header class="dm-heading">
        <h1>{{ $order->domain }}</h1>
        <span class="dm-badge">Prueba</span>
    </header>

    @if (session('domain_status'))
        <p class="dns-notice" role="status">{{ session('domain_status') }}</p>
    @endif
    @if ($errors->any())
        <p class="dns-notice" role="alert">{{ $errors->first() }}</p>
    @endif
    @switch($tab)
        @case('domain') @include('domain-overview') @break
        @case('products') @include('domain-products') @break
        @case('access') @include('domain-access') @break
        @case('dns') @include('domain-dns') @break
    @endswitch
@endsection
