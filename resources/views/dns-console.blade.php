@extends('layout')

@section('main-class', 'dns-console')

@section('content')
    <div class="shell dns-shell">
        <aside class="dns-rail">
            <a class="text-link" href="{{ route('dashboard.domains') }}">← Mis dominios</a>
            <strong>{{ $site->managed_domain }}</strong>
            <nav aria-label="Herramientas de DNS">
                <a href="{{ route('dashboard.dns.index', $params) }}" @if(request()->routeIs('dashboard.dns.index')) aria-current="page" @endif>@include('nav-icon', ['icon' => 'grid']) Registros DNS</a>
                <a href="{{ route('dashboard.dns.analytics', $params) }}" @if(request()->routeIs('dashboard.dns.analytics')) aria-current="page" @endif>@include('nav-icon', ['icon' => 'compare']) Consultas DNS</a>
                <a href="{{ route('dashboard.dns.settings', $params) }}" @if(request()->routeIs('dashboard.dns.settings')) aria-current="page" @endif>@include('nav-icon', ['icon' => 'server']) Nameservers y ajustes</a>
            </nav>
        </aside>
        <div class="dns-body">
            @if (session('dns_status'))<p class="dns-notice" role="status">{{ session('dns_status') }}</p>@endif
            @foreach ($errors->all() as $error)<p class="dns-notice" role="alert">{{ $error }}</p>@endforeach
            @yield('dns-content')
        </div>
    </div>
@endsection
