@extends('dns-console')

@section('title', __('Registros DNS · Hostino'))

@section('dns-content')
    <h1>{{ __('Registros DNS') }}</h1>
    <p>{{ __('Consultá y editá cómo tu dominio dirige el tráfico y el correo.') }}</p>

    <details class="dm-details" id="connect-site" @if(request()->boolean('connect') || $errors->hasAny(['verification', 'target'])) open @endif>
        <summary>{{ __('Conectar un sitio de EpicStudio') }}</summary>
        <p>{{ __('Copiá los datos de conexión de tu sitio. Se agregarán los CNAME del dominio y de www, y el TXT de verificación. Los registros existentes se conservan.') }}</p>
        <form method="POST" class="trust-form" action="{{ route('dashboard.dns.connect', $params) }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <label>{{ __('Destino CNAME') }}<input name="target" required maxlength="253" autocomplete="off" placeholder="{{ __('Servidor indicado en EpicStudio') }}"></label>
            <label>{{ __('Valor TXT de _epic-verify') }}<input name="verification" required autocomplete="off" placeholder="epic-verify=…"></label>
            <label class="checkbox-label"><input type="checkbox" name="confirmed" required> {{ __('Autorizo publicar estos registros en') }} {{ $site->managed_domain }}.</label>
            <button class="button">{{ __('Conectar sitio') }}</button>
        </form>
    </details>

    <div class="dns-toolbar">
        <form method="GET" action="{{ route('dashboard.dns.index') }}" class="dns-filters" role="search" aria-label="{{ __('Filtrar registros') }}">
            @isset($params['zone'])<input type="hidden" name="zone" value="{{ $params['zone'] }}">@endisset
            <input aria-label="{{ __('Buscar registros DNS') }}" placeholder="{{ __('Buscar registros DNS') }}" name="search" value="{{ request('search') }}">
            <select name="type" aria-label="{{ __('Tipo de registro') }}">
                <option value="">{{ __('Todos los tipos') }}</option>
                @foreach ($types as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>@endforeach
            </select>
            <select name="proxied" aria-label="{{ __('Estado del proxy') }}">
                <option value="">{{ __('Cualquier proxy') }}</option>
                <option value="1" @selected(request('proxied') === '1')>{{ __('Con proxy') }}</option>
                <option value="0" @selected(request('proxied') === '0')>{{ __('Solo DNS') }}</option>
            </select>
            <button class="dns-secondary" type="submit">{{ __('Filtrar') }}</button>
        </form>
        <div class="dns-actions">
            <a class="dns-secondary" href="{{ route('dashboard.dns.export', $params) }}">{{ __('Exportar') }}</a>
            <a class="dns-secondary" href="#dns-import">{{ __('Importar') }}</a>
            <a class="button" href="#dns-add">{{ __('Agregar registro') }}</a>
        </div>
    </div>

    <div class="dns-table" role="region" aria-label="{{ __('Registros existentes') }}" tabindex="0">
        <table>
            <caption>{{ $totalCount }} {{ $totalCount === 1 ? __('registro') : __('registros') }}</caption>
            <thead><tr>
                @foreach (['type' => __('Tipo'), 'name' => __('Nombre'), 'content' => __('Valor'), 'proxied' => 'Proxy', 'ttl' => 'TTL'] as $key => $label)
                    <th scope="col" @if(request('order') === $key) aria-sort="{{ request('direction') === 'desc' ? 'descending' : 'ascending' }}" @endif>
                        <a href="{{ route('dashboard.dns.index', $params + ['order' => $key, 'direction' => request('order') === $key && request('direction') !== 'desc' ? 'desc' : 'asc'] + request()->only('search', 'type', 'proxied')) }}">{{ $label }}</a>
                    </th>
                @endforeach
                <th scope="col">{{ __('Etiquetas') }}</th><th scope="col">{{ __('Comentario') }}</th><th scope="col">{{ __('Acciones') }}</th>
            </tr></thead>
            <tbody>
                @forelse ($records as $entry)
                    <tr>
                        <td><span class="dns-type">{{ $entry['type'] }}</span></td>
                        <td>{{ $entry['name'] }}</td>
                        <td><code>{{ $entry['content'] ?? json_encode($entry['data'] ?? []) }}</code>
                            @isset($entry['priority'])<small>{{ __('Prioridad') }} {{ $entry['priority'] }}</small>@endisset
                        </td>
                        <td>{{ ($entry['proxiable'] ?? false) ? (($entry['proxied'] ?? false) ? __('Con proxy') : __('Solo DNS')) : '—' }}</td>
                        <td>{{ ($entry['ttl'] ?? 1) === 1 ? 'Auto' : $entry['ttl'].' s' }}</td>
                        <td>{{ implode(', ', $entry['tags'] ?? []) ?: '—' }}</td>
                        <td>{{ ($entry['comment'] ?? '') ?: '—' }}</td>
                        <td>
                            @if (in_array($entry['type'], $types, true) && ! str_contains((string) ($entry['content'] ?? ''), '.cfargotunnel.com'))
                                <a href="#dns-edit-{{ $entry['id'] }}">{{ __('Editar') }}</a>
                            @else
                                <span>{{ __('Solo lectura') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">{{ __('No hay registros para mostrar.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($page > 1 || $page < $totalPages)
        <nav class="dns-actions" aria-label="{{ __('Páginas de registros') }}">
            @if ($page > 1)<a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">{{ __('Anterior') }}</a>@endif
            <span>{{ __('Página') }} {{ $page }} {{ __('de') }} {{ max(1, $totalPages) }}</span>
            @if ($page < $totalPages)<a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">{{ __('Siguiente') }}</a>@endif
        </nav>
    @endif

    @foreach ($records as $entry)
        @if (in_array($entry['type'], $types, true) && ! str_contains((string) ($entry['content'] ?? ''), '.cfargotunnel.com'))
            <section class="dashboard-panel dns-target" id="dns-edit-{{ $entry['id'] }}">
                <h2>{{ __('Editar') }} {{ $entry['type'] }} · {{ $entry['name'] }}</h2>
                <form method="POST" action="{{ route('dashboard.dns.update', ['record' => $entry['id']] + $params) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                    @include('dns-fields', ['record' => $entry])
                    <button class="button" type="submit">{{ __('Guardar cambios') }}</button>
                </form>
                <form class="dns-delete" method="POST" action="{{ route('dashboard.dns.destroy', ['record' => $entry['id']] + $params) }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                    <label><input type="checkbox" name="confirm_delete" required> {{ __('Confirmo eliminar este registro') }}</label>
                    <button class="dns-secondary" type="submit">{{ __('Eliminar') }}</button>
                </form>
            </section>
        @endif
    @endforeach

    <section class="dashboard-panel dns-target" id="dns-add">
        <h2>{{ __('Agregar registro') }}</h2>
        <form method="POST" action="{{ route('dashboard.dns.store', $params) }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            @include('dns-fields', ['record' => null])
            <button class="button" type="submit">{{ __('Guardar registro') }}</button>
        </form>
    </section>
    <section class="dashboard-panel dns-target" id="dns-import">
        <h2>{{ __('Importar archivo de zona') }}</h2>
        <p>{{ __('Usá un archivo de texto en formato BIND, de hasta 256 KB.') }}</p>
        <form method="POST" enctype="multipart/form-data" action="{{ route('dashboard.dns.import', $params) }}" class="trust-form">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <label>{{ __('Archivo BIND') }}<input type="file" name="zone_file" accept=".txt,.zone,.db,text/plain" required></label>
            <label class="checkbox-label"><input name="proxied" type="checkbox" value="1"> {{ __('Activar proxy cuando el registro lo permita') }}</label>
            <label class="checkbox-label"><input name="confirmed" type="checkbox" required> {{ __('Confirmo importar los registros a') }} {{ $site->managed_domain }}</label>
            <button class="button" type="submit">{{ __('Importar registros') }}</button>
        </form>
    </section>
@endsection
