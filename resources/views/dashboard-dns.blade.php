@extends('layout')

@section('title', 'Registros DNS · Hostino')

@section('content')
    <div class="dashboard">
        @include('dashboard-nav')
        <h1>Registros DNS</h1>
        <p>{{ $site->managed_domain }}</p>
        @if (session('dns_status'))
            <p role="status">{{ session('dns_status') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p role="alert">{{ $error }}</p>
        @endforeach

        <details class="dashboard-panel">
            <summary>Agregar registro</summary>
            <form method="POST" action="{{ route('dashboard.dns.store') }}">
                @csrf
                <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                @include('dns-fields', ['record' => null])
                <p>Usá @ para el dominio raíz y TTL 1 para el valor automático.</p>
                <button class="button" type="submit">Guardar registro</button>
            </form>
        </details>

        <div class="dns-table" role="region" aria-label="Registros existentes" tabindex="0">
            <table>
                <thead><tr><th>Tipo</th><th>Nombre</th><th>Valor</th><th>TTL</th><th>Acciones</th></tr></thead>
                <tbody>
                    @forelse ($records as $entry)
                        <tr>
                            <td>{{ $entry['type'] }}</td><td>{{ $entry['name'] }}</td>
                            <td>{{ $entry['content'] ?? '' }}</td><td>{{ $entry['ttl'] === 1 ? 'Auto' : $entry['ttl'] }}</td>
                            <td>
                                @if (in_array($entry['type'], $types, true))
                                    <details>
                                        <summary>Editar</summary>
                                        <form method="POST" action="{{ route('dashboard.dns.update', $entry['id']) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                                            @include('dns-fields', ['record' => $entry])
                                            <button class="button" type="submit">Guardar cambios</button>
                                        </form>
                                        <form method="POST" action="{{ route('dashboard.dns.destroy', $entry['id']) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
                                            <label><input type="checkbox" name="confirm_delete" required> Confirmo eliminar este registro</label>
                                            <button class="button" type="submit">Eliminar</button>
                                        </form>
                                    </details>
                                @else
                                    Solo lectura
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Todavía no hay registros en esta página.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($page > 1 || $page < $totalPages)
            <nav class="dashboard-nav" aria-label="Páginas de registros">
                @if ($page > 1)<a href="{{ route('dashboard.dns.index', ['page' => $page - 1]) }}">Anterior</a>@endif
                @if ($page < $totalPages)<a href="{{ route('dashboard.dns.index', ['page' => $page + 1]) }}">Siguiente</a>@endif
            </nav>
        @endif
    </div>
@endsection
