<div class="dns-table">
    <table>
        <thead><tr><th>Tipo</th><th>Servidor</th><th></th></tr></thead>
        <tbody>
            @forelse ($zone['name_servers'] ?? [] as $server)
                <tr><td><span class="dns-type">NS</span></td><td><code>{{ $server }}</code></td><td><button class="dns-secondary" data-copy="{{ $server }}">Copiar</button></td></tr>
            @empty
                <tr><td colspan="3">El proveedor todavía no devolvió nameservers para esta zona.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
