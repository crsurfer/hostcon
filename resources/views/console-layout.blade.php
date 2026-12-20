<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', __('Mi cuenta · Hostino'))</title>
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
    $dnsPage = request()->routeIs('dashboard.dns.*');
    $panel = request()->routeIs('dashboard.domain');
    $context = $platform ? 'hostino.co' : ($dnsPage ? $site->managed_domain : ($panel ? $order->domain : (request()->routeIs('dashboard') ? 'Hostino' : __('Mi cuenta'))));
    $links = [
        'home' => [route('dashboard'), __('Inicio')],
        'domains' => [route('dashboard.domains'), __('Mis dominios')],
        'search' => [route('storefront.search'), __('Buscar dominio')],
    ];
    if (auth()->check()) {
        foreach (['migration'=>'Migrar dominio', 'dns'=>'Zonas DNS', 'email'=>'Correo', 'billing'=>'Facturación', 'invoices'=>'Facturas', 'profile'=>'Configuración'] as $key => $label) {
            $links[$key] = [route('dashboard.account', $key), __($label)];
        }
    }
    if (session()->has('hosting.site_id')) {
        $links['hosting'] = [route('hosting.show'), 'Hosting'];
    }
    if ($dnsPage) {
        foreach (['index'=>'Registros', 'analytics'=>'Analítica', 'settings'=>'Nameservers y ajustes'] as $key => $label) {
            $links[$key] = [route('dashboard.dns.'.$key, $params), __($label)];
        }
    } elseif (auth()->user()?->isPlatformAdmin()) {
        $links['platform'] = [route('dashboard.account','platform'), __('Registros de hostino.co')];
        $links['nameservers'] = [route('dashboard.account','nameservers'), __('Nameservers de hostino.co')];
    }
@endphp
<a href="#contenido" class="skip-link">{{ __('Ir al contenido') }}</a>
<aside id="rail">
    <div class="rail-brand">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>hostino<span class="brand-dot">.</span></a>
        <button class="mobile" data-menu aria-label="{{ __('Cerrar menú') }}">×</button>
    </div>
    <nav aria-label="{{ __('Panel de Hostino') }}">
        <button class="quick" data-search>@include('nav-icon',['icon'=>'search']) {{ __('Buscar…') }} <kbd>Ctrl K</kbd></button>
        @if ($dnsPage || $panel || $platform)
            <a href="{{ $links['domains'][0] }}">{{ __('← Volver a dominios') }}</a>
        @endif
        <a href="{{ $links['home'][0] }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>@include('nav-icon',['icon'=>'grid']) {{ __('Inicio') }}</a>
        @auth
            <details hidden id="recent" data-user="{{ auth()->id() }}">
                <summary>@include('nav-icon',['icon'=>'link']) {{ __('Recientes') }}</summary>
                <div></div>
            </details>
        @endauth
        <details open>
            <summary>@include('nav-icon',['icon'=>'globe']) {{ __('Dominios') }}</summary>
            <div>
                @foreach (['domains','search','migration'] as $key)
                    @isset($links[$key])<a href="{{ $links[$key][0] }}">{{ $links[$key][1] }}</a>@endisset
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
                    @foreach (['dns','index','analytics','settings','platform','nameservers'] as $key)
                        @isset($links[$key])<a href="{{ $links[$key][0] }}">{{ $links[$key][1] }}</a>@endisset
                    @endforeach
                </div>
            </details>
        @endif
        @isset($links['hosting'][0])<a href="{{ $links['hosting'][0] }}">@include('nav-icon',['icon'=>'window']) Hosting</a>@endisset
        @auth
            <a href="{{ $links['email'][0] }}">@include('nav-icon',['icon'=>'mail']) {{ __('Correo') }}</a>
            <small>{{ __('Cuenta') }}</small>
            <a href="{{ $links['billing'][0] }}" @if($section === 'invoices') aria-current="page" @endif>@include('nav-icon',['icon'=>'billing']) {{ __('Facturación') }}</a>
            <a href="{{ $links['profile'][0] }}">@include('nav-icon',['icon'=>'account']) {{ __('Configuración') }}</a>
        @endauth
    </nav>
</aside>
<header class="bar">
    <button class="mobile" data-menu aria-expanded="false" aria-label="{{ __('Abrir menú') }}" aria-controls="rail">☰</button>
    <a href="{{ $links['home'][0] }}" class="context">{{ $context }}</a>
    @include('language-menu')
    <a href="{{ route('help') }}">@include('nav-icon',['icon'=>'help']) {{ __('Ayuda') }}</a>
    @auth
        <details class="profile">
            <summary aria-label="{{ __('Menú de usuario') }}">{{ mb_strtoupper(mb_substr(auth()->user()->name,0,1)) }}</summary>
            <div>
                <strong>{{ auth()->user()->name }}</strong><p>{{ auth()->user()->email }}</p>
                <a href="{{ $links['profile'][0] }}">{{ __('Configuración') }}</a>
                <a href="{{ $links['billing'][0] }}">{{ __('Facturación') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button>{{ __('Cerrar sesión') }}</button></form>
            </div>
        </details>
    @endauth
</header>
<main id="contenido" class="@yield('main-class')">@yield('content')</main>
<dialog id="finder" aria-label="{{ __('Búsqueda rápida') }}">
    <button data-close aria-label="{{ __('Cerrar') }}">×</button>
    <input type="search" aria-label="{{ __('Buscar en mi cuenta') }}" placeholder="{{ __('Buscar en mi cuenta') }}" autofocus>
    <div>
        @foreach($links as [$href, $label])<a href="{{ $href }}">{{ $label }}</a>@endforeach
        @foreach($domains ?? [] as $item)<a href="{{ route('dashboard.domain',$item) }}">{{ $item->domain }}</a>@endforeach
        @foreach($zones ?? [] as $item)<a href="{{ route('dashboard.dns.index',['zone'=>$item->id]) }}">DNS · {{ $item->managed_domain }}</a>@endforeach
        <p hidden>{{ __('Sin resultados') }}</p>
    </div>
</dialog>
@stack('scripts')
</body>
</html>
