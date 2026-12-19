<section class="dm-section">
    @if ($invited)
        <div class="dm-row">
            <div>
                <h2>{{ $role === 'transfer' ? 'Recibir el control del dominio de prueba' : 'Invitación de lectura' }}</h2>
                <p>Solo afecta al panel de pruebas de Hostino. No incluye el pedido, la facturación ni el DNS público.</p>
            </div>
            <form class="dm-inline" method="POST" action="{{ $endpoint }}">
                @csrf
                <button class="button" name="action" value="accept">Aceptar</button>
                <button class="quiet-button" name="action" value="decline">Rechazar</button>
            </form>
        </div>
    @else
        @if ($owner)
            <div class="dm-row">
                <div><h2>Compartir acceso</h2><p>Invitá a otra cuenta de Hostino a consultar el dominio. La invitación aparece en Mis dominios durante 7 días.</p></div>
                <form class="dm-inline" action="{{ $endpoint }}" method="POST">
                    @csrf
                    <input type="email" name="email" placeholder="nombre@ejemplo.com" aria-label="Correo de la cuenta invitada" required>
                    <button class="button" name="action" value="invite">Invitar</button>
                </form>
            </div>
            @foreach ($members as $member)
                <div class="dm-row">
                    <div><strong>{{ $member->email }}</strong><p>{{ $member->expires_at && now()->isAfter($member->expires_at) ? 'Invitación vencida' : match ($member->role) { 'transfer' => 'Cambio de titular pendiente', 'invite' => 'Invitación pendiente', default => 'Solo lectura' } }}</p></div>
                    <form method="POST" action="{{ $endpoint }}">
                        @csrf
                        <input type="hidden" name="user" value="{{ $member->user_id }}">
                        <button class="quiet-button" name="action" value="revoke">Retirar acceso</button>
                    </form>
                </div>
            @endforeach
            <details class="dm-details" @if ($errors->any() && old('action') === 'transfer') open @endif>
                <summary>Cambiar titular en Hostino</summary>
                <p>Al aceptar la otra cuenta, perderás el control del panel de prueba y se retirarán los accesos compartidos. La facturación, el titular registral y el DNS real no cambian.</p>
                <form class="trust-form" action="{{ $endpoint }}" method="POST">
                    @csrf
                    <label>Correo de la nueva cuenta<input type="email" name="email" required></label>
                    <label>Escribí {{ $order->domain }} para confirmar<input name="domain" required autocomplete="off"></label>
                    <label class="checkbox-label"><input type="checkbox" name="confirmed" required> Entiendo que perderé el control del panel.</label>
                    <button class="button" name="action" value="transfer">Solicitar cambio</button>
                </form>
            </details>
        @else
            <div class="dm-row"><h2>Tu acceso</h2><strong>Solo lectura</strong></div>
        @endif
        <div class="dm-row">
            <div><h2>Transferencia a otro registrador</h2><p>El desbloqueo y el código de autorización se gestionan con el registrador. Los dominios de prueba no se pueden transferir fuera de Hostino.</p></div>
            <strong>{{ isset($registration['locked']) ? ($registration['locked'] ? 'Bloqueada' : 'Desbloqueada') : 'Sin confirmar' }}</strong>
        </div>
    @endif
</section>
