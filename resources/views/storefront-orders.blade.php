@if ($orders->isEmpty())
    <p>Todavía no hay pedidos para mostrar.</p>
@else
    <ul class="domain-results">
        @foreach ($orders as $order)
            <li>
                <a class="text-link" href="{{ route('storefront.order', $order) }}">{{ $order->domain }}</a>
                <span>{{ match($order->status) {'paid' => 'Pago de prueba confirmado', 'expired' => 'Sesión vencida', default => 'Pago pendiente'} }}</span>
            </li>
        @endforeach
    </ul>
@endif
