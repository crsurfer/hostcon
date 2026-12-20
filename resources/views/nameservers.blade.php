<div class="dns-table">
    <table>
        <thead><tr><th>{{ __('Tipo') }}</th><th>{{ __('Servidor') }}</th><th></th></tr></thead>
        <tbody>
            @forelse ($zone['name_servers'] ?? [] as $server)
                <tr><td><span class="dns-type">NS</span></td><td><code>{{ $server }}</code></td><td><button class="dns-secondary" data-copy="{{ $server }}">{{ __('Copiar') }}</button></td></tr>
            @empty
                <tr><td colspan="3">{{ __('El proveedor todavía no devolvió nameservers para esta zona.') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
