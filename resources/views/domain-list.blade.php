@if (session('domain_status'))<p role="status" class="dns-notice">{{ __(session('domain_status')) }}</p>@endif
@if ($showPlatform)
    <section class="dm-section">
        <div class="dm-row">
            <div><h2><a href="{{ route('dashboard.account','platform') }}">hostino.co</a></h2><p>{{ __('Plataforma · Solo lectura') }}</p></div>
            <div class="dns-actions">
                <a class="text-link" href="{{ route('dashboard.account','platform') }}">{{ __('Registros DNS') }}</a>
                <a class="text-link" href="{{ route('dashboard.account','nameservers') }}">Nameservers</a>
            </div>
        </div>
    </section>
@endif
@if ($domains->isNotEmpty())
    <section class="dm-section" aria-label="{{ __('Dominios de prueba') }}">
        @foreach ($domains as $domain)
            <div class="dm-row">
                <div>
                    <h2><a href="{{ route('dashboard.domain', $domain) }}">{{ $domain->domain }}</a></h2>
                    <p>{{ $domain->domainOwnerId() === (int) auth()->id() ? __('Prueba') : __('Compartido') }} · {{ match($domain->domain_settings['state'] ?? null) {
                        'registered' => __('Registro en Sandbox'), 'registering','submitting','sync','updating' => __('En curso'),
                        'failed','unavailable' => __('Requiere revisión'), default => __('Sin registrar'),
                    } }}</p>
                </div>
                <a class="text-link" aria-label="{{ __('Administrar') }} {{ $domain->domain }}" href="{{ route('dashboard.domain', $domain) }}">{{ __('Administrar →') }}</a>
            </div>
        @endforeach
    </section>
@endif
@if ($zones->isNotEmpty())
    <h2>{{ __('DNS real') }}</h2>
    <section class="dm-section">
        @foreach ($zones as $zone)
            <div class="dm-row">
                <div><h2>{{ $zone->managed_domain }}</h2><p>{{ __('Zona vinculada · Los cambios se publican en Internet.') }}</p></div>
                <a class="text-link" href="{{ route('dashboard.dns.index', ['zone' => $zone->id]) }}">{{ __('Abrir panel DNS →') }}</a>
            </div>
        @endforeach
    </section>
@endif
@if (! $showPlatform && $domains->isEmpty() && $zones->isEmpty())
    <p>{{ __('Cuando se confirme el pago, vas a poder administrar tu dominio desde acá.') }}</p>
@endif

@include('page-navigation',['items'=>$domains])
@include('page-navigation',['items'=>$zones])
