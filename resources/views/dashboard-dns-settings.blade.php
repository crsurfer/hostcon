@extends('dns-console')

@section('title', 'Nameservers y ajustes DNS · Hostino')

@section('dns-content')
    <h1>Nameservers y ajustes</h1>
    <p>Delegación, firma DNSSEC y opciones de la zona.</p>
    <section class="dashboard-panel">
        <h2>Nameservers asignados</h2>
        <p>Copiá estos valores al registrador del dominio para delegar el DNS.</p>
        <ul class="dns-nameservers">
            @forelse ($zone['name_servers'] ?? [] as $server)
                <li><span class="dns-type">NS</span><code>{{ $server }}</code></li>
            @empty
                <li>El proveedor todavía no devolvió nameservers para esta zona.</li>
            @endforelse
        </ul>
        @if (! empty($zone['vanity_name_servers']))
            <p>Personalizados: {{ implode(', ', $zone['vanity_name_servers']) }}</p>
        @endif
        <p>Estado de la zona: <strong>{{ match($zone['status'] ?? null) {'active' => 'Activa', 'pending' => 'Pendiente de delegación', default => 'Sin confirmar'} }}</strong>
            @if(isset($zone['plan']['name'])) · Plan {{ $zone['plan']['name'] }} @endif
        </p>
        @if (in_array(data_get($options, 'nameservers.type'), ['cloudflare.standard', 'cloudflare.advanced'], true))
            @include('dns-setting-form', ['label' => 'Modo de nameservers', 'setting' => 'nameservers', 'current' => $options['nameservers']['type'],
                'values' => ['cloudflare.standard' => 'Estándar', 'cloudflare.advanced' => 'Avanzado']])
        @endif
    </section>

    <section class="dashboard-panel">
        <h2>DNSSEC</h2>
        @if ($dnssec === null)
            <p>El proveedor no permite consultar DNSSEC para esta zona en este momento.</p>
        @else
            <p>Estado: <strong>{{ match($dnssec['status'] ?? null) {'active' => 'Activo', 'pending' => 'Pendiente', 'disabled' => 'Desactivado', default => 'En transición'} }}</strong>.</p>
            @if (! empty($dnssec['ds']))
                <p>Registro DS para el registrador:</p><code class="dns-ds">{{ $dnssec['ds'] }}</code>
                <p>Si vas a desactivar DNSSEC, quitá primero el registro DS en el registrador para evitar fallos de resolución.</p>
            @endif
            @include('dns-setting-form', ['label' => 'Firma DNSSEC', 'setting' => 'dnssec', 'current' => in_array($dnssec['status'] ?? '', ['active', 'pending'], true) ? '1' : '0'])
            @foreach (['dnssec_multi_signer' => ['multi_signer', 'Firma con varios proveedores'], 'dnssec_presigned' => ['pre_signed', 'DNSSEC prefirmado'], 'dnssec_use_nsec3' => ['nsec3', 'Denegación autenticada con NSEC3']] as $field => [$setting, $label])
                @if (array_key_exists($field, $dnssec))
                    @include('dns-setting-form', ['label' => $label, 'setting' => $setting, 'current' => $dnssec[$field] ? '1' : '0'])
                @endif
            @endforeach
        @endif
    </section>

    <section class="dashboard-panel">
        <h2>Opciones de la zona</h2>
        @if ($options === null)
            <p>El proveedor no permite consultar estos ajustes para esta zona en este momento.</p>
        @else
            @foreach (['multi_provider' => 'DNS con varios proveedores', 'flatten_all_cnames' => 'Aplanar todos los CNAME'] as $setting => $label)
                @if (array_key_exists($setting, $options))
                    @include('dns-setting-form', ['label' => $label, 'setting' => $setting, 'current' => $options[$setting] ? '1' : '0'])
                @endif
            @endforeach
            @isset($options['ns_ttl'])<p>TTL de nameservers: {{ $options['ns_ttl'] }} segundos.</p>@endisset
        @endif
    </section>
@endsection
