<div class="dm-row">
    <div><h2>Protección DNSSEC</h2><p>Revisá la firma de los registros y la configuración de la zona.</p></div>
    <a class="text-link" href="{{ route('dashboard.dns.settings', ['zone' => $zone->id]) }}">Ver ajustes →</a>
</div>
<div class="dm-row">
    <h2>Consultas DNS</h2>
    <a class="text-link" href="{{ route('dashboard.dns.analytics', ['zone' => $zone->id]) }}">Ver actividad →</a>
</div>
