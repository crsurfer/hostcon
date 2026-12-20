<section class="dm-section">
    @if ($invited)
        <div class="dm-row">
            <div>
                <h2>{{ $role === 'transfer' ? __('Recibir el control del dominio de prueba') : __('Invitación de lectura') }}</h2>
                <p>{{ __('Solo afecta al panel de pruebas de Hostino. No incluye el pedido, la facturación ni el DNS público.') }}</p>
            </div>
            <form class="dm-inline" method="POST" action="{{ $endpoint }}">
                @csrf
                <button class="button" name="action" value="accept">{{ __('Aceptar') }}</button>
                <button class="quiet-button" name="action" value="decline">{{ __('Rechazar') }}</button>
            </form>
        </div>
    @else
        @if ($owner)
            <div class="dm-row">
                <div><h2>{{ __('Compartir acceso') }}</h2><p>{{ __('Invitá a otra cuenta de Hostino a consultar el dominio. La invitación aparece en Mis dominios durante 7 días.') }}</p></div>
                <form class="dm-inline" action="{{ $endpoint }}" method="POST">
                    @csrf
                    <input type="email" name="email" placeholder="nombre@ejemplo.com" aria-label="{{ __('Correo de la cuenta invitada') }}" required>
                    <button class="button" name="action" value="invite">{{ __('Invitar') }}</button>
                </form>
            </div>
            @foreach ($members as $member)
                <div class="dm-row">
                    <div><strong>{{ $member->email }}</strong><p>{{ $member->expires_at && now()->isAfter($member->expires_at) ? __('Invitación vencida') : match ($member->role) { 'transfer' => __('Cambio de titular pendiente'), 'invite' => __('Invitación pendiente'), default => __('Solo lectura') } }}</p></div>
                    <form method="POST" action="{{ $endpoint }}">
                        @csrf
                        <input type="hidden" name="user" value="{{ $member->user_id }}">
                        <button class="quiet-button" name="action" value="revoke">{{ __('Retirar acceso') }}</button>
                    </form>
                </div>
            @endforeach
            <details class="dm-details" @if ($errors->any() && old('action') === 'transfer') open @endif>
                <summary>{{ __('Cambiar titular en Hostino') }}</summary>
                <p>{{ __('Al aceptar la otra cuenta, perderás el control del panel de prueba y se retirarán los accesos compartidos. La facturación, el titular registral y el DNS real no cambian.') }}</p>
                <form class="trust-form" action="{{ $endpoint }}" method="POST">
                    @csrf
                    <label>{{ __('Correo de la nueva cuenta') }}<input type="email" name="email" required></label>
                    <label>{{ __('Escribí') }} {{ $order->domain }} {{ __('para confirmar') }}<input name="domain" required autocomplete="off"></label>
                    <label class="checkbox-label"><input type="checkbox" name="confirmed" required> {{ __('Entiendo que perderé el control del panel.') }}</label>
                    <button class="button" name="action" value="transfer">{{ __('Solicitar cambio') }}</button>
                </form>
            </details>
        @else
            <div class="dm-row"><h2>{{ __('Tu acceso') }}</h2><strong>{{ __('Solo lectura') }}</strong></div>
        @endif
        <div class="dm-row">
            <div><h2>{{ __('Transferencia a otro registrador') }}</h2><p>{{ __('El desbloqueo y el código de autorización se gestionan con el registrador. Los dominios de prueba no se pueden transferir fuera de Hostino.') }}</p></div>
            <strong>{{ isset($registration['locked']) ? ($registration['locked'] ? __('Bloqueada') : __('Desbloqueada')) : __('Sin confirmar') }}</strong>
        </div>
    @endif
</section>
