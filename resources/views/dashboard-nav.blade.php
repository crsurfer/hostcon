<nav class="dashboard-nav" aria-label="{{ __('Panel de Hostino') }}">
    @foreach (['dashboard' => __('Resumen'), 'hosting.show' => __('Hosting y facturación'), 'dashboard.domains' => __('Dominios')] as $route => $label)
        <a href="{{ route($route) }}" @if(request()->routeIs($route) || ($route === 'dashboard.domains' && request()->routeIs('dashboard.dns.*'))) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
