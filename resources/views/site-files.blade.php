@extends('console-layout')
@section('title', __('Archivos').' · Hostino')
@section('content')
    <h1>{{ __('Archivos') }}</h1>
    <p>{{ $site->name }} · Cloud9</p>
    <section class="dm-section">
        <div class="dm-row">
            <div>
                <h2>{{ __('Almacenamiento') }}</h2>
                <p>{{ number_format($inventory['used']/1048576, 1) }} MB / {{ number_format($inventory['quota']/1048576) }} MB</p>
                <progress aria-label="{{ __('Almacenamiento') }}" max="{{ $inventory['quota'] }}" value="{{ $inventory['used'] }}"></progress>
            </div>
            <a class="dns-secondary" href="{{ $base }}/assets">{{ __('Administrar en Epic Studio') }} ↗</a>
        </div>
        <div class="dm-row">
            <div><h2>{{ __('Respaldo cifrado') }}</h2><p>{{ __('Solo se puede restaurar en el sitio original de Epic Studio.') }}</p></div>
            <a class="dns-secondary" href="{{ $base }}/settings/backup">{{ __('Descargar respaldo') }}</a>
        </div>
    </section>
    <h2 class="dm-title">{{ __('Tus archivos subidos') }}</h2>
    <p>{{ __('Para descargar, iniciá sesión en Epic Studio como propietario.') }}</p>
    <section class="dm-section">
        @forelse($inventory['files'] as $file)
            <div class="dm-row">
                <div><h2>{{ $file['name'] }}</h2><p>{{ number_format($file['size']/1024,1) }} KB</p></div>
                <a class="text-link" href="{{ $base }}/assets/{{ $file['id'] }}/download" aria-label="{{ __('Descargar') }} {{ $file['name'] }}">{{ __('Descargar') }}</a>
            </div>
        @empty
            <p>{{ __('No hay archivos disponibles en esta página.') }}</p>
        @endforelse
    </section>
    <nav class="dns-actions">
        @if($page > 1)<a href="{{ route('hosting.files',['page'=>$page-1]) }}">← {{ __('Anterior') }}</a>@endif
        @if($inventory['more'] ?? false)<a href="{{ route('hosting.files',['page'=>$page+1]) }}">{{ __('Siguiente') }} →</a>@endif
    </nav>
@endsection
