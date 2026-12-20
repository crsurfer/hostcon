@php
    $expiry = empty($registration['expires_at']) ? null : \Illuminate\Support\Carbon::parse($registration['expires_at']);
@endphp
<div class="dm-summary">
    <div><span>{{ __('Registro') }}</span><strong>{{ match($state) {
        'registered' => ($registration['status'] ?? '') === 'active' ? __('Activo en pruebas') : ($registration['status'] ?? __('En revisión')),
        'submitting', 'registering', 'sync' => __('Procesando'), 'updating' => __('Actualizando'), 'unavailable' => __('No disponible'),
        'failed' => __('Requiere revisión'), default => __('Sin registrar'),
    } }}</strong></div>
    <div><span>{{ $expiry ? __('Vencimiento') : __('Vencimiento estimado') }}</span><strong>{{ ($expiry ?? $order->domain_expires_at)->format('d/m/Y') }}</strong></div>
    <div><span>{{ __('Renovación de referencia') }}</span><strong>US${{ number_format($order->renewal_cents / 100, 2) }} <small>{{ __('/ año') }}</small></strong></div>
</div>
<section class="dm-section">
    <div class="dm-row">
        <div>
            <h2>{{ __('Registro del dominio') }}</h2>
            <p>{{ __('El pago de prueba está confirmado. Registrar Sandbox no reserva el nombre en Internet ni genera cargos.') }}</p>
            @if (! $ready)
                <p>{{ __('La conexión con el registrador no está habilitada para este dominio.') }}</p>
            @elseif (! session('domain_status') && isset($order->domain_settings['message']))
                <p>{{ $order->domain_settings['message'] }}</p>
            @endif
        </div>
        @if ($owner && $ready)
            <form method="POST" action="{{ $endpoint }}">
                @csrf
                <button class="button" name="action" value="{{ $order->registrar_domain ? 'sync' : 'register' }}">{{ $order->registrar_domain ? __('Actualizar estado') : __('Registrar en pruebas') }}</button>
            </form>
        @endif
    </div>
    <div class="dm-row">
        <div><h2>{{ __('Renovación automática') }}</h2><p>{{ isset($registration['auto_renew']) ? ($registration['auto_renew'] ? __('Activada') : __('Desactivada')) : __('Disponible cuando el registrador confirme el alta.') }}</p></div>
        @if ($owner && $ready && $state === 'registered')
            <form method="POST" action="{{ $endpoint }}">
                @csrf
                <input type="hidden" name="renew" value="{{ $registration['auto_renew'] ? 0 : 1 }}">
                <button class="dm-switch" type="submit" role="switch" aria-label="{{ __('Renovación automática de prueba') }}" aria-checked="{{ $registration['auto_renew'] ? 'true' : 'false' }}" name="action" value="renew"></button>
            </form>
        @endif
    </div>
    <div class="dm-row">
        <div><h2>{{ __('Privacidad del titular') }}</h2><p>{{ __('Protección de datos en los resultados públicos de registro.') }}</p></div>
        <strong>{{ match($registration['privacy_mode'] ?? null) { 'redaction' => __('Datos ocultos'), 'off' => __('Desactivada'), default => $registration['privacy_mode'] ?? __('Sin confirmar') } }}</strong>
    </div>
    <div class="dm-row">
        <div><h2>{{ __('Servidores de nombres') }}</h2><p>{{ $zone ? __('Hay una zona DNS real vinculada a tu cuenta.') : __('El registro de prueba no crea una zona DNS pública.') }}</p></div>
        <a class="text-link" href="{{ route('dashboard.domain', [$order, 'dns']) }}">{{ __('Ver DNS →') }}</a>
    </div>
</section>
