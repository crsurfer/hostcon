<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Mi cuenta · Hostino')</title>
    <script src="{{ asset('hostino-theme.js') }}?v={{ filemtime(public_path('hostino-theme.js')) }}"></script>
    @foreach (['hostino.css','console.css'] as $sheet)
        <link rel="stylesheet" href="{{ asset($sheet) }}?v={{ filemtime(public_path($sheet)) }}">
    @endforeach
    <script defer src="{{ asset('console.js') }}?v={{ filemtime(public_path('console.js')) }}"></script>
</head>
<body class="console">
@php
    $section = request()->route('section');
    $platform = in_array($section, ['platform','nameservers'], true);
    $admin = auth()->check() && (string) auth()->id() === (string) config('hostcon.admin_user_id');
    $dnsPage = request()->routeIs('dashboard.dns.*');
    $panel = request()->routeIs('dashboard.domain');
    $context = $platform ? 'hostino.co' : ($dnsPage ? $site->managed_domain : ($panel ? $order->domain : 'Mi cuenta'));
    $links = ['Inicio' => route('dashboard'), 'Dominios' => route('dashboard.domains'), 'Buscar dominio' => route('storefront.search')];
    if (auth()->check()) {
        foreach (['migration'=>'Migrar dominio','dns'=>'Zonas DNS','email'=>'Correo','billing'=>'Facturación','invoices'=>'Facturas','profile'=>'Configuración'] as $key => $label) {
            $links[$label] = route('dashboard.account', $key);
        }
    }
    if (session()->has('hosting.site_id')) {
        $links['Hosting'] = route('hosting.show');
    }
    if ($dnsPage) {
        foreach (['index'=>'Registros','analytics'=>'Analítica','settings'=>'Nameservers y ajustes'] as $key => $label) {
            $links[$label] = route('dashboard.dns.'.$key, $params);
        }
    } elseif ($admin) {
        $links['Registros de hostino.co'] = route('dashboard.account','platform');
        $links['Nameservers de hostino.co'] = route('dashboard.account','nameservers');
    }
@endphp
<a href="#contenido" class="skip-link">Ir al contenido</a>
<aside id="rail">
    <div class="rail-brand">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>hostino<span class="brand-dot">.</span></a>
        <button class="mobile" data-menu aria-label="Cerrar menú">×</button>
    </div>
    <nav aria-label="Panel de Hostino">
        <button class="quick" data-search>@include('nav-icon',['icon'=>'search']) Buscar… <kbd>Ctrl K</kbd></button>
        @if ($dnsPage || $panel || $platform)
            <a href="{{ $links['Dominios'] }}">← Volver a dominios</a>
        @endif
        <a href="{{ $links['Inicio'] }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>@include('nav-icon',['icon'=>'grid']) Inicio</a>
        @auth
            <details hidden id="recent" data-user="{{ auth()->id() }}">
                <summary>@include('nav-icon',['icon'=>'link']) Recientes</summary>
                <div></div>
            </details>
        @endauth
        <details open>
            <summary>@include('nav-icon',['icon'=>'globe']) Dominios</summary>
            <div>
                @foreach (['Dominios','Buscar dominio','Migrar dominio'] as $label)
                    @isset($links[$label])<a href="{{ $links[$label] }}">{{ $label === 'Dominios' ? 'Mis dominios' : $label }}</a>@endisset
                @endforeach
            </div>
        </details>
        @if($panel && !$invited)
            <details open>
                <summary>@include('nav-icon',['icon'=>'window']) {{ $context }}</summary>
                <div>
                    @foreach ($tabs as $key => [$icon,$label])
                        <a href="{{ route('dashboard.domain', [$order,$key]) }}" @if($tab === $key) aria-current="page" @endif>{{ $label }}</a>
                    @endforeach
                </div>
            </details>
        @endif
        @if(auth()->check() || $dnsPage)
            <details open>
                <summary>@include('nav-icon',['icon'=>'server']) DNS</summary>
                <div>
                    @foreach (['Zonas DNS','Registros','Analítica','Nameservers y ajustes','Registros de hostino.co','Nameservers de hostino.co'] as $label)
                        @isset($links[$label])<a href="{{ $links[$label] }}">{{ $label }}</a>@endisset
                    @endforeach
                </div>
            </details>
        @endif
        @isset($links['Hosting'])<a href="{{ $links['Hosting'] }}">@include('nav-icon',['icon'=>'window']) Hosting</a>@endisset
        @auth
            <a href="{{ $links['Correo'] }}">@include('nav-icon',['icon'=>'mail']) Correo</a>
            <small>Cuenta</small>
            <a href="{{ $links['Facturación'] }}" @if($section === 'invoices') aria-current="page" @endif>@include('nav-icon',['icon'=>'billing']) Facturación</a>
            <a href="{{ $links['Configuración'] }}">@include('nav-icon',['icon'=>'account']) Configuración</a>
        @endauth
    </nav>
</aside>
<header class="bar">
    <button class="mobile" data-menu aria-label="Abrir menú" aria-controls="rail">☰</button>
    <a href="{{ $links['Inicio'] }}" class="context">{{ $context }}</a>
    <a href="{{ route('help') }}">@include('nav-icon',['icon'=>'help']) Ayuda</a>
    @auth
        <details class="profile">
            <summary aria-label="Menú de usuario">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</summary>
            <div>
                <strong>{{ auth()->user()->name }}</strong><p>{{ auth()->user()->email }}</p>
                <a href="{{ $links['Configuración'] }}">Configuración</a>
                <a href="{{ $links['Facturación'] }}">Facturación</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button>Cerrar sesión</button></form>
            </div>
        </details>
    @endauth
</header>
<main id="contenido" class="@yield('main-class')">@yield('content')</main>
<dialog id="finder" aria-label="Búsqueda rápida">
    <button data-close aria-label="Cerrar">×</button>
    <input type="search" aria-label="Buscar en mi cuenta" placeholder="Buscar en mi cuenta" autofocus>
    <div>
        @foreach($links as $label => $href)<a href="{{ $href }}">{{ $label }}</a>@endforeach
        @foreach($domains ?? [] as $item)<a href="{{ route('dashboard.domain',$item) }}">{{ $item->domain }}</a>@endforeach
        @foreach($zones ?? [] as $item)<a href="{{ route('dashboard.dns.index',['zone'=>$item->id]) }}">DNS · {{ $item->managed_domain }}</a>@endforeach
        <p hidden>Sin resultados</p>
    </div>
</dialog>
@stack('scripts')
</body>
</html>
