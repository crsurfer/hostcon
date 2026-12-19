<section class="dm-section">
    @if ($zone)
        <div class="dm-row">
            <div><h2>Zona DNS real</h2><p>Esta zona se vinculó por separado. Los cambios que hagas en su editor sí afectan el dominio público.</p></div>
            <a class="button" href="{{ route('dashboard.dns.index', ['zone' => $zone->id]) }}">Abrir editor DNS</a>
        </div>
        @if ($zoneError)<p role="alert">{{ $zoneError }}</p>@endif
        <div class="dm-row">
            <h2>Servidores de nombres</h2>
            <div>@foreach ($nameservers as $server)<p>{{ $server }}</p>@endforeach</div>
        </div>
        @include('domain-record')
    @else
        <div class="dm-row">
            <div><h2>Sin zona DNS vinculada</h2><p>Solo podés editar zonas verificadas de tu cuenta. Un pedido de prueba no da acceso al DNS de un dominio real, aunque tenga el mismo nombre.</p></div>
            <a class="text-link" href="{{ route('dashboard.domains') }}">Mis zonas →</a>
        </div>
    @endif
</section>
