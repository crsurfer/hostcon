<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', __('Hosting administrado y conexión de dominios para tu sitio web.'))">
    <title>@yield('title', __('Hostino | Hosting y dominios'))</title>
    <script src="{{ asset('hostino-theme.js') }}?v={{ filemtime(public_path('hostino-theme.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('hostino.css') }}?v={{ filemtime(public_path('hostino.css')) }}">
</head>
<body>
    @php($insideConsole = request()->routeIs('dashboard', 'dashboard.*', 'admin.*'))
    <a href="#contenido" class="skip-link">{{ __('Ir al contenido') }}</a>
    <header class="site-header">
        <div class="shell header-row">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>hostino<span class="brand-dot">.</span></a>
            @if (! $insideConsole)
            <nav class="main-nav" aria-label="{{ __('Navegación principal') }}">
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'globe']) {{ __('Dominios') }}</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('domains') }}">@include('nav-icon', ['icon' => 'globe']) <span>{{ __('Opciones de dominio') }}<small>{{ __('Elegí la dirección de tu sitio') }}</small></span></a></li>
                        <li><a href="{{ route('domains') }}#direccion-incluida">@include('nav-icon', ['icon' => 'pointer']) <span>{{ __('Dirección incluida') }}<small>{{ __('Empezá con el nombre de tu plan') }}</small></span></a></li>
                        <li><a href="{{ route('domains') }}#dominio-propio">@include('nav-icon', ['icon' => 'link']) <span>{{ __('Conectar un dominio') }}<small>{{ __('Usá el nombre que ya tenés') }}</small></span></a></li>
                        <li><a href="{{ route('storefront.search') }}">@include('nav-icon', ['icon' => 'plus']) <span>{{ __('Buscar un dominio') }}<small>{{ __('Compará nombres y extensiones') }}</small></span></a></li>
                    </ul>
                </details>
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'server']) Hosting</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('hosting.plans') }}">@include('nav-icon', ['icon' => 'server']) <span>{{ __('Hosting web') }}<small>{{ __('Qué incluye tu alojamiento') }}</small></span></a></li>
                        <li><a href="{{ route('hosting.plans') }}#planes">@include('nav-icon', ['icon' => 'compare']) <span>{{ __('Comparar planes') }}<small>{{ __('Precios mensuales, anuales y renovaciones') }}</small></span></a></li>
                        <li><a href="{{ route('help') }}#facturacion">@include('nav-icon', ['icon' => 'billing']) <span>{{ __('Gestionar mi plan') }}<small>{{ __('Ubicá tu suscripción y su estado') }}</small></span></a></li>
                    </ul>
                </details>
                <a class="nav-direct" href="{{ route('help') }}#correo">@include('nav-icon', ['icon' => 'mail']) {{ __('Correo') }}</a>
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'help']) {{ __('Ayuda') }}</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('help') }}">@include('nav-icon', ['icon' => 'help']) <span>{{ __('Centro de ayuda') }}</span></a></li>
                        <li><a href="{{ route('help') }}#publicacion">@include('nav-icon', ['icon' => 'publish']) <span>{{ __('Ayuda para publicar') }}</span></a></li>
                        <li><a href="{{ route('help') }}#dominios">@include('nav-icon', ['icon' => 'globe']) <span>{{ __('Ayuda con dominios') }}</span></a></li>
                    </ul>
                </details>
            </nav>
            @endif
            <div class="header-account">
                @include('language-menu')
                <a class="button button-nav" href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">@include('nav-icon', ['icon' => 'account']) {{ __('Mi cuenta') }}</a>
            </div>
        </div>
    </header>
    @unless ($insideConsole || request()->routeIs('home', 'login', 'register', 'google.confirm', 'password.*'))
        <section class="domain-search-section" aria-label="{{ __('Buscador de dominios') }}">
            @include('domain-search')
        </section>
    @endunless
    <main id="contenido" class="@yield('main-class', 'shell page')">@yield('content')</main>
    <footer class="site-footer">
        <div class="shell footer-grid">
            <div class="footer-brand">
                <a class="brand" href="{{ route('home') }}">hostino<span class="brand-dot">.</span></a>
                <p>{{ __('Hosting administrado y dominios.') }}</p>
                <div class="theme-picker" role="group" aria-label="{{ __('Tema del sitio') }}" data-theme-picker hidden>
                    <button type="button" data-theme-choice="system" aria-label="{{ __('Tema del sistema') }}" title="{{ __('Sistema') }}" aria-pressed="true">@include('nav-icon', ['icon' => 'window'])</button>
                    <button type="button" data-theme-choice="light" aria-label="{{ __('Tema claro') }}" title="{{ __('Claro') }}" aria-pressed="false">@include('nav-icon', ['icon' => 'sun'])</button>
                    <button type="button" data-theme-choice="dark" aria-label="{{ __('Tema oscuro') }}" title="{{ __('Oscuro') }}" aria-pressed="false">@include('nav-icon', ['icon' => 'moon'])</button>
                </div>
            </div>
            <nav aria-labelledby="footer-hosting">
                <h2 id="footer-hosting">Hosting</h2>
                <a href="{{ route('hosting.plans') }}">{{ __('Hosting web') }}</a>
                <a href="{{ route('hosting.plans') }}#planes">{{ __('Planes y renovaciones') }}</a>
                <a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ __('Gestionar mi hosting') }}</a>
            </nav>
            <nav aria-labelledby="footer-domains">
                <h2 id="footer-domains">{{ __('Dominios') }}</h2>
                <a href="{{ route('domains') }}#direccion-incluida">{{ __('Dirección incluida') }}</a>
                <a href="{{ route('domains') }}#dominio-propio">{{ __('Conectar un dominio') }}</a>
                <a href="{{ route('storefront.search') }}">{{ __('Buscar un dominio') }}</a>
            </nav>
            <nav aria-labelledby="footer-support">
                <h2 id="footer-support">{{ __('Recursos') }}</h2>
                <a href="{{ route('help') }}">{{ __('Centro de ayuda') }}</a>
                <a href="{{ route('help') }}#correo">{{ __('Correo empresarial') }}</a>
                <a href="{{ route('help') }}#facturacion">{{ __('Facturación') }}</a>
            </nav>
            <nav aria-labelledby="footer-account">
                <h2 id="footer-account">Hostino</h2>
                <a href="{{ route('epic') }}">{{ __('Colaboraciones') }}</a>
                <a href="{{ route('help') }}#publicacion">{{ __('Cómo publicar') }}</a>
                <a href="{{ route(auth()->check() ? 'dashboard' : 'login') }}">{{ __('Entrar a mi cuenta') }}</a>
            </nav>
        </div>
        <div class="shell footer-bottom">
            <span>© {{ now()->year }} Hostino</span>
            <nav class="footer-legal" aria-label="{{ __('Información legal y privacidad') }}">
                @foreach ([
                    'privacy' => 'Política de privacidad',
                    'security' => 'Reportar un problema de seguridad',
                    'terms' => 'Términos de uso',
                    'trademark' => 'Uso de marca',
                    'privacy.choices' => 'Opciones de privacidad',
                ] as $routeName => $label)
                    <a href="{{ route($routeName) }}" @if(request()->routeIs($routeName)) aria-current="page" @endif>{{ __($label) }}</a>
                @endforeach
            </nav>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
