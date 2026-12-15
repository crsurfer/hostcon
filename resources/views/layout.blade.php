<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', 'Hosting administrado y conexión de dominios para tu sitio web.')">
    <title>@yield('title', 'Hostino | Hosting y dominios')</title>
    <script src="{{ asset('hostino-theme.js') }}?v={{ filemtime(public_path('hostino-theme.js')) }}"></script>
    <link rel="stylesheet" href="{{ asset('hostino.css') }}?v={{ filemtime(public_path('hostino.css')) }}">
</head>
<body>
    <a href="#contenido" class="skip-link">Ir al contenido</a>
    <header class="site-header">
        <div class="shell header-row">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>hostino<span class="brand-dot">.</span></a>
            <nav class="main-nav" aria-label="Navegación principal">
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'globe']) Dominios</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('domains') }}">@include('nav-icon', ['icon' => 'globe']) <span>Opciones de dominio<small>Elegí la dirección de tu sitio</small></span></a></li>
                        <li><a href="{{ route('domains') }}#direccion-incluida">@include('nav-icon', ['icon' => 'pointer']) <span>Dirección incluida<small>Empezá con el nombre de tu plan</small></span></a></li>
                        <li><a href="{{ route('domains') }}#dominio-propio">@include('nav-icon', ['icon' => 'link']) <span>Conectar un dominio<small>Usá el nombre que ya tenés</small></span></a></li>
                        <li><a href="{{ route('domains') }}#registro">@include('nav-icon', ['icon' => 'plus']) <span>Registrar un dominio<small>Consultá opciones desde tu sitio</small></span></a></li>
                    </ul>
                </details>
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'window']) Sitios web</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('home') }}#crear-sitio">@include('nav-icon', ['icon' => 'window']) <span>Creación de sitios<small>De la idea al contenido de tu web</small></span></a></li>
                        <li><a href="{{ route('home') }}#ejemplos">@include('nav-icon', ['icon' => 'grid']) <span>Ideas para tu página<small>Servicios, negocios locales y portafolios</small></span></a></li>
                        <li><a href="{{ route('epic') }}">@include('nav-icon', ['icon' => 'edit']) <span>Editor de EpicStudio<small>Creá y editá con nuestro partner</small></span></a></li>
                        <li><a href="{{ route('epic') }}#activar">@include('nav-icon', ['icon' => 'publish']) <span>Publicar un sitio<small>Conectá el alojamiento desde tu panel</small></span></a></li>
                    </ul>
                </details>
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'server']) Hosting</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('hosting.plans') }}">@include('nav-icon', ['icon' => 'server']) <span>Hosting web<small>Qué incluye tu alojamiento</small></span></a></li>
                        <li><a href="{{ route('hosting.plans') }}#planes">@include('nav-icon', ['icon' => 'compare']) <span>Comparar planes<small>Precios mensuales, anuales y renovaciones</small></span></a></li>
                        <li><a href="{{ route('help') }}#facturacion">@include('nav-icon', ['icon' => 'billing']) <span>Gestionar mi plan<small>Ubicá tu suscripción y su estado</small></span></a></li>
                    </ul>
                </details>
                <a class="nav-direct" href="{{ route('help') }}#correo">@include('nav-icon', ['icon' => 'mail']) Correo</a>
                <details class="nav-menu" name="hostino-menu">
                    <summary>@include('nav-icon', ['icon' => 'help']) Ayuda</summary>
                    <ul class="nav-panel">
                        <li><a href="{{ route('help') }}">@include('nav-icon', ['icon' => 'help']) <span>Centro de ayuda</span></a></li>
                        <li><a href="{{ route('help') }}#publicacion">@include('nav-icon', ['icon' => 'publish']) <span>Ayuda para publicar</span></a></li>
                        <li><a href="{{ route('help') }}#dominios">@include('nav-icon', ['icon' => 'globe']) <span>Ayuda con dominios</span></a></li>
                    </ul>
                </details>
            </nav>
            <a class="button button-nav" href="{{ route('dashboard') }}">@include('nav-icon', ['icon' => 'account']) Mi cuenta</a>
        </div>
    </header>
    <main id="contenido" class="@yield('main-class', 'shell page')">@yield('content')</main>
    <footer class="site-footer">
        <div class="shell footer-grid">
            <div class="footer-brand">
                <a class="brand" href="{{ route('home') }}">hostino<span class="brand-dot">.</span></a>
                <p>Hosting administrado y dominios.</p>
                <div class="theme-picker" role="group" aria-label="Tema del sitio" data-theme-picker hidden>
                    <button type="button" data-theme-choice="system" aria-label="Tema del sistema" title="Sistema" aria-pressed="true">@include('nav-icon', ['icon' => 'window'])</button>
                    <button type="button" data-theme-choice="light" aria-label="Tema claro" title="Claro" aria-pressed="false">@include('nav-icon', ['icon' => 'sun'])</button>
                    <button type="button" data-theme-choice="dark" aria-label="Tema oscuro" title="Oscuro" aria-pressed="false">@include('nav-icon', ['icon' => 'moon'])</button>
                </div>
            </div>
            <nav aria-labelledby="footer-hosting">
                <h2 id="footer-hosting">Hosting</h2>
                <a href="{{ route('hosting.plans') }}">Hosting web</a>
                <a href="{{ route('hosting.plans') }}#planes">Planes y renovaciones</a>
                <a href="{{ route('epic') }}#activar">Activar alojamiento</a>
            </nav>
            <nav aria-labelledby="footer-domains">
                <h2 id="footer-domains">Dominios</h2>
                <a href="{{ route('domains') }}#direccion-incluida">Dirección incluida</a>
                <a href="{{ route('domains') }}#dominio-propio">Conectar un dominio</a>
                <a href="{{ route('domains') }}#registro">Registrar un dominio</a>
            </nav>
            <nav aria-labelledby="footer-support">
                <h2 id="footer-support">Recursos</h2>
                <a href="{{ route('help') }}">Centro de ayuda</a>
                <a href="{{ route('help') }}#correo">Correo empresarial</a>
                <a href="{{ route('help') }}#facturacion">Facturación</a>
            </nav>
            <nav aria-labelledby="footer-account">
                <h2 id="footer-account">Cuenta e integración</h2>
                <a href="{{ route('epic') }}">Hostino y EpicStudio</a>
                <a href="{{ route('epic') }}#activar">Cómo publicar</a>
                <a href="{{ route('dashboard') }}">Entrar a mi cuenta</a>
            </nav>
        </div>
        <div class="shell footer-bottom">
            <span>© {{ now()->year }} Hostino</span>
            <nav class="footer-legal" aria-label="Información legal y privacidad">
                @foreach ([
                    'privacy' => 'Política de privacidad',
                    'security' => 'Reportar un problema de seguridad',
                    'terms' => 'Términos de uso',
                    'trademark' => 'Uso de marca',
                    'privacy.choices' => 'Opciones de privacidad',
                ] as $routeName => $label)
                    <a href="{{ route($routeName) }}" @if(request()->routeIs($routeName)) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </footer>
    @stack('scripts')
</body>
</html>
