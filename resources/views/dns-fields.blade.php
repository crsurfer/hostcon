<div class="dns-fields">
    <label>Tipo
        <select name="type" required>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(($record['type'] ?? 'A') === $type)>{{ $type }}</option>
            @endforeach
        </select>
    </label>
    <label>Nombre
        <input name="name" value="{{ $record['name'] ?? '' }}" placeholder="www o @" maxlength="253" required>
    </label>
    <label>Valor
        <input name="content" value="{{ $record['content'] ?? '' }}" maxlength="4096" required>
    </label>
    <label>TTL en segundos
        <input type="number" name="ttl" value="{{ $record['ttl'] ?? 1 }}" min="1" max="86400" required>
    </label>
    <label>Prioridad MX
        <input type="number" name="priority" value="{{ $record['priority'] ?? 10 }}" min="0" max="65535">
    </label>
</div>
