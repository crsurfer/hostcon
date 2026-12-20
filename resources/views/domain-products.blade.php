<section class="dm-section">
    <div class="dm-row">
        <div><h2>{{ __('Hosting Cloud9') }}</h2><p>@include('hosting-inclusions'){{ __('. El plan incluye una dirección web.') }}</p></div>
        @if ($buyer)<strong>{{ $order->interval === 'yearly' ? __('Anual') : __('Mensual') }} · US${{ number_format($order->hosting_cents / 100, 2) }}</strong>@endif
    </div>
    <div class="dm-row">
        <div><h2>{{ __('Conectar un sitio') }}</h2><p>{{ __('Usá los registros A, AAAA o CNAME que te indique tu plataforma de publicación.') }}</p></div>
        @if ($zone)
            <a class="text-link" href="{{ route('dashboard.dns.index', ['zone' => $zone->id, 'connect' => 1]) }}#connect-site">{{ __('Conectar sitio →') }}</a>
        @else
            <a class="text-link" href="{{ route('dashboard.domain', [$order, 'dns']) }}">{{ __('Ver DNS →') }}</a>
        @endif
    </div>
    <div class="dm-row">
        <div><h2>{{ __('Correo con tu dominio') }}</h2><p>{{ __('Los buzones se contratan por separado. Con una zona activa podés configurar los registros MX y TXT de tu proveedor.') }}</p></div>
        <a class="text-link" href="{{ route('help') }}#correo">{{ __('Ver ayuda →') }}</a>
    </div>
    @if ($buyer)
        <div class="dm-row"><h2>{{ __('Facturación') }}</h2><a class="text-link" href="{{ route('storefront.order', $order) }}">{{ __('Ver pedido →') }}</a></div>
    @endif
</section>
