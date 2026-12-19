@extends('dns-console')

@section('title', 'Registros DNS · Hostino')

@section('dns-content')
    <h1>Registros DNS</h1>
    <p>Consultá y editá cómo tu dominio dirige el tráfico y el correo.</p>

    <details class="dm-details" id="connect-site" @if(request()->boolean('connect') || $errors->hasAny(['verification', 'target'])) open @endif>
        <summary>Conectar un sitio de EpicStudio</summary>
        <p>Copiá los datos de conexión de tu sitio. Se agregarán los CNAME del dominio y de www, y el TXT de verificación. Los registros existentes se conservan.</p>
        <form method="POST" class="trust-form" action="{{ route('dashboard.dns.connect', $params) }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <label>Destino CNAME<input name="target" required maxlength="253" autocomplete="off" placeholder="Servidor indicado en EpicStudio"></label>
            <label>Valor TXT de _epic-verify<input name="verification" required autocomplete="off" placeholder="epic-verify=…"></label>
            <label class="checkbox-label"><input type="checkbox" name="confirmed" required> Autorizo publicar estos registros en {{ $site->managed_domain }}.</label>
            <button class="button">Conectar sitio</button>
        </form>
    </details>

    <div class="dns-toolbar">
        <form method="GET" action="{{ route('dashboard.dns.index') }}" class="dns-filters" role="search" aria-label="Filtrar registros">
            @isset($params['zone'])<input type="hidden" name="zone" value="{{ $params['zone'] }}">@endisset
            <input aria-label="Buscar registros DNS" placeholder="Buscar registros DNS" name="search" value="{{ request('search') }}">
            <select name="type" aria-label="Tipo de registro">
                <option value="">Todos los tipos</option>
                @foreach ($types as $type)<option value="{{ $type }}" @selected(request('type') === $type)>{{ $type }}</option>@endforeach
            </select>
            <select name="proxied" aria-label="Estado del proxy">
                <option value="">Cualquier proxy</option>
                <option value="1" @selected(request('proxied') === '1')>Con proxy</option>
                <option value="0" @selected(request('proxied') === '0')>Solo DNS</option>
            </select>
            <button class="dns-secondary" type="submit">Filtrar</button>
        </form>
        <div class="dns-actions">
            <a class="dns-secondary" href="{{ route('dashboard.dns.export', $params) }}">Exportar</a>
            <a class="dns-secondary" href="#dns-import">Importar</a>
            <a class="button" href="#dns-add">Agregar registro</a>
        </div>
    </div>

    <div class="dns-table" role="region" aria-label="Registros existentes" tabindex="0">
        <table>
            <caption>{{ $totalCount }} {{ $totalCount === 1 ? 'registro' : 'registros' }}</caption>
            <thead><tr>
                @foreach (['type' => 'Tipo', 'name' => 'Nombre', 'content' => 'Valor', 'proxied' => 'Proxy', 'ttl' => 'TTL'] as $key => $label)
                    <th scope="col" @if(request('order') === $key) aria-sort="{{ request('direction') === 'desc' ? 'descending' : 'ascending' }}" @endif>
                        <a href="{{ route('dashboard.dns.index', $params + ['order' => $key, 'direction' => request('order') === $key && request('direction') !== 'desc' ? 'desc' : 'asc'] + request()->only('search', 'type', 'proxied')) }}">{{ $label }}</a>
                    </th>
                @endforeach
                <th scope="col">Etiquetas</th><th scope="col">Comentario</th><th scope="col">Acciones</th>
            </tr></thead>
            <tbody>
                @forelse ($records as $entry)
                    <tr>
                        <td><span class="dns-type">{{ $entry['type'] }}</span></td>
                        <td>{{ $entry['name'] }}</td>
                        <td><code>{{ $entry['content'] ?? json_encode($entry['data'] ?? []) }}</code>
                            @isset($entry['priority'])<small>Prioridad {{ $entry['priority'] }}</small>@endisset
                        </td>
                        <td>{{ ($entry['proxiable'] ?? false) ? (($entry['proxied'] ?? false) ? 'Con proxy' : 'Solo DNS') : '—' }}</td>
                        <td>{{ ($entry['ttl'] ?? 1) === 1 ? 'Auto' : $entry['ttl'].' s' }}</td>
                        <td>{{ implode(', ', $entry['tags'] ?? []) ?: '—' }}</td>
                        <td>{{ ($entry['comment'] ?? '') ?: '—' }}</td>
                        <td>
                            @if (in_array($entry['type'], $types, true) && ! str_contains((string) ($entry['content'] ?? ''), '.cfargotunnel.com'))
                                <a href="#dns-edit-{{ $entry['id'] }}">Editar</a>
                            @else
                                <span>Solo lectura</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">No hay registros para mostrar.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($page > 1 || $page < $totalPages)
        <nav class="dns-actions" aria-label="Páginas de registros">
            @if ($page > 1)<a href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Anterior</a>@endif
            <span>Página {{ $page }} de {{ max(1, $totalPages) }}</span>
            @if ($page < $totalPages)<a href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Siguiente</a>@endif
        </nav>
    @endif

    @foreach ($records as $entry)
        @if (in_array($entry['type'], $types, true) && ! str_contains((string) ($entry['content'] ?? ''), '.cfargotunnel.com'))
            <section class="dashboard-panel dns-target" id="dns-edit-{{ $entry['id'] }}">
                <h2>Editar {{ $entry['type'] }} · {{ $entry['name'] }}</h2>
                <form method="POST" action="{{ route('dashboard.dns.update', ['record' => $entry['id']] + $params) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                    @include('dns-fields', ['record' => $entry])
                    <button class="button" type="submit">Guardar cambios</button>
                </form>
                <form class="dns-delete" method="POST" action="{{ route('dashboard.dns.destroy', ['record' => $entry['id']] + $params) }}">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                    <label><input type="checkbox" name="confirm_delete" required> Confirmo eliminar este registro</label>
                    <button class="dns-secondary" type="submit">Eliminar</button>
                </form>
            </section>
        @endif
    @endforeach

    <section class="dashboard-panel dns-target" id="dns-add">
        <h2>Agregar registro</h2>
        <form method="POST" action="{{ route('dashboard.dns.store', $params) }}">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            @include('dns-fields', ['record' => null])
            <button class="button" type="submit">Guardar registro</button>
        </form>
    </section>
    <section class="dashboard-panel dns-target" id="dns-import">
        <h2>Importar archivo de zona</h2>
        <p>Usá un archivo de texto en formato BIND, de hasta 256 KB.</p>
        <form method="POST" enctype="multipart/form-data" action="{{ route('dashboard.dns.import', $params) }}" class="trust-form">
            @csrf
            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
            <label>Archivo BIND<input type="file" name="zone_file" accept=".txt,.zone,.db,text/plain" required></label>
            <label class="checkbox-label"><input name="proxied" type="checkbox" value="1"> Activar proxy cuando el registro lo permita</label>
            <label class="checkbox-label"><input name="confirmed" type="checkbox" required> Confirmo importar los registros a {{ $site->managed_domain }}</label>
            <button class="button" type="submit">Importar registros</button>
        </form>
    </section>
@endsection
