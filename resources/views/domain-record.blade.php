<div class="dm-row">
    <div><h2>{{ __('Protección DNSSEC') }}</h2><p>{{ __('Revisá la firma de los registros y la configuración de la zona.') }}</p></div>
    <a class="text-link" href="{{ route('dashboard.dns.settings', ['zone' => $zone->id]) }}">{{ __('Ver ajustes →') }}</a>
</div>
<div class="dm-row">
    <h2>{{ __('Consultas DNS') }}</h2>
    <a class="text-link" href="{{ route('dashboard.dns.analytics', ['zone' => $zone->id]) }}">{{ __('Ver actividad →') }}</a>
</div>
