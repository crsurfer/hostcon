@extends('dns-console')

@section('title', __('Nameservers y ajustes DNS · Hostino'))

@section('dns-content')
    <h1>{{ __('Nameservers y ajustes') }}</h1>
    <p>{{ __('Delegación, firma DNSSEC y opciones de la zona.') }}</p>
    <section class="dashboard-panel">
        <h2>{{ __('Nameservers asignados') }}</h2>
        <p>{{ __('Copiá estos valores al registrador del dominio para delegar el DNS.') }}</p>
        @include('nameservers')
        @if (! empty($zone['vanity_name_servers']))
            <p>{{ __('Personalizados:') }} {{ implode(', ', $zone['vanity_name_servers']) }}</p>
        @endif
        <p>{{ __('Estado de la zona:') }} <strong>{{ match($zone['status'] ?? null) {'active' => __('Activa'), 'pending' => __('Pendiente de delegación'), default => __('Sin confirmar')} }}</strong>
            @if(isset($zone['plan']['name'])) · Plan {{ $zone['plan']['name'] }} @endif
        </p>
        @if (in_array(data_get($options, 'nameservers.type'), ['cloudflare.standard', 'cloudflare.advanced'], true))
            @include('dns-setting-form', ['label' => __('Modo de nameservers'), 'setting' => 'nameservers', 'current' => $options['nameservers']['type'],
                'values' => ['cloudflare.standard' => __('Estándar'), 'cloudflare.advanced' => __('Avanzado')]])
        @endif
    </section>

    <section class="dashboard-panel">
        <h2>DNSSEC</h2>
        @if ($dnssec === null)
            <p>{{ __('El proveedor no permite consultar DNSSEC para esta zona en este momento.') }}</p>
        @else
            <p>{{ __('Estado:') }} <strong>{{ match($dnssec['status'] ?? null) {'active' => __('Activo'), 'pending' => __('Pendiente'), 'disabled' => __('Desactivado'), default => __('En transición')} }}</strong>.</p>
            @if (! empty($dnssec['ds']))
                <p>{{ __('Registro DS para el registrador:') }}</p><code class="dns-ds">{{ $dnssec['ds'] }}</code>
                <p>{{ __('Si vas a desactivar DNSSEC, quitá primero el registro DS en el registrador para evitar fallos de resolución.') }}</p>
            @endif
            @include('dns-setting-form', ['label' => __('Firma DNSSEC'), 'setting' => 'dnssec', 'current' => in_array($dnssec['status'] ?? '', ['active', 'pending'], true) ? '1' : '0'])
            @foreach (['dnssec_multi_signer' => ['multi_signer', __('Firma con varios proveedores')], 'dnssec_presigned' => ['pre_signed', __('DNSSEC prefirmado')], 'dnssec_use_nsec3' => ['nsec3', __('Denegación autenticada con NSEC3')]] as $field => [$setting, $label])
                @if (array_key_exists($field, $dnssec))
                    @include('dns-setting-form', ['label' => $label, 'setting' => $setting, 'current' => $dnssec[$field] ? '1' : '0'])
                @endif
            @endforeach
        @endif
    </section>

    <section class="dashboard-panel">
        <h2>{{ __('Opciones de la zona') }}</h2>
        @if ($options === null)
            <p>{{ __('El proveedor no permite consultar estos ajustes para esta zona en este momento.') }}</p>
        @else
            @foreach (['multi_provider' => __('DNS con varios proveedores'), 'flatten_all_cnames' => __('Aplanar todos los CNAME')] as $setting => $label)
                @if (array_key_exists($setting, $options))
                    @include('dns-setting-form', ['label' => $label, 'setting' => $setting, 'current' => $options[$setting] ? '1' : '0'])
                @endif
            @endforeach
            @isset($options['ns_ttl'])<p>{{ __('TTL de nameservers:') }} {{ $options['ns_ttl'] }} {{ __('segundos.') }}</p>@endisset
        @endif
    </section>
@endsection
