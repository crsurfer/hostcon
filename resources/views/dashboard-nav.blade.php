<nav class="dashboard-nav" aria-label="Panel de Hostino">
    @foreach (['dashboard' => 'Resumen', 'hosting.show' => 'Hosting y facturación', 'dashboard.domains' => 'Dominios'] as $route => $label)
        <a href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'dashboard.domains' && request()->routeIs('dashboard.dns.*'))) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
