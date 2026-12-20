@if ($orders->isEmpty())
    <p>{{ __('Todavía no hay pedidos para mostrar.') }}</p>
@else
    <ul class="domain-results">
        @foreach ($orders as $order)
            <li>
                <a class="text-link" href="{{ route('storefront.order', $order) }}">{{ $order->domain }}</a>
                <span>{{ match($order->status) {'paid' => __('Pago de prueba confirmado'), 'expired' => __('Sesión vencida'), default => __('Pago pendiente')} }}</span>
            </li>
        @endforeach
    </ul>
@endif
