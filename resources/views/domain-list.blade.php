@if (session('domain_status'))<p role="status" class="dns-notice">{{ session('domain_status') }}</p>@endif
@if ($domains->isNotEmpty())
    <section class="dm-section" aria-label="Dominios de prueba">
        @foreach ($domains as $domain)
            <div class="dm-row">
                <div>
                    <h2><a href="{{ route('dashboard.domain', $domain) }}">{{ $domain->domain }}</a></h2>
                    <p>{{ $domain->domainOwnerId() === (int) auth()->id() ? 'Prueba' : 'Compartido' }} · {{ match($domain->domain_settings['state'] ?? null) {
                        'registered' => 'Registro en Sandbox', 'registering','submitting','sync','updating' => 'En curso',
                        'failed','unavailable' => 'Requiere revisión', default => 'Sin registrar',
                    } }}</p>
                </div>
                <a class="text-link" aria-label="Administrar {{ $domain->domain }}" href="{{ route('dashboard.domain', $domain) }}">Administrar →</a>
            </div>
        @endforeach
    </section>
@endif
@if ($zones->isNotEmpty())
    <h2>DNS real</h2>
    <section class="dm-section">
        @foreach ($zones as $zone)
            <div class="dm-row">
                <div><h2>{{ $zone->managed_domain }}</h2><p>Zona vinculada · Los cambios se publican en Internet.</p></div>
                <a class="text-link" href="{{ route('dashboard.dns.index', ['zone' => $zone->id]) }}">Abrir panel DNS →</a>
            </div>
        @endforeach
    </section>
@endif
@if ($domains->isEmpty() && $zones->isEmpty())
    <p>Cuando se confirme el pago, vas a poder administrar tu dominio desde acá.</p>
@endif
