<div class="dns-fields">
    <label>{{ __('Tipo') }}
        <select name="type" required>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(($record['type'] ?? 'A') === $type)
                    @if(in_array($type, \App\Services\CloudflareDns::STRUCTURED_TYPES, true)) data-structured @endif
                    @if(in_array($type, \App\Services\CloudflareDns::PROXY_TYPES, true)) data-proxiable @endif>{{ $type }}</option>
            @endforeach
        </select>
    </label>
    <label>{{ __('Nombre') }}
        <input name="name" value="{{ $record['name'] ?? '' }}" placeholder="{{ __('www o @') }}" maxlength="253" required>
    </label>
    <label class="dns-value">{{ __('Valor') }}
        <input name="content" value="{{ $record['content'] ?? '' }}" maxlength="4096">
    </label>
    <label class="dns-structured">{{ __('Campos del registro (JSON)') }}
        <textarea name="record_data" maxlength="8192" rows="4" placeholder='{"target":"mail.ejemplo.com","port":443,"priority":10,"weight":5}'>{{ isset($record['data']) ? json_encode($record['data'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '' }}</textarea>
    </label>
    <label>{{ __('TTL en segundos') }}
        <input type="number" name="ttl" value="{{ $record['ttl'] ?? 1 }}" min="1" max="86400" required>
        <small>{{ __('1 usa el TTL automático.') }}</small>
    </label>
    <label class="dns-priority">{{ __('Prioridad MX') }}
        <input type="number" name="priority" value="{{ $record['priority'] ?? 10 }}" min="0" max="65535">
    </label>
    <label class="dns-proxy">Proxy
        <select name="proxied">
            <option value="0" @selected(! ($record['proxied'] ?? false))>{{ __('Solo DNS') }}</option>
            <option value="1" @selected($record['proxied'] ?? false)>{{ __('Con proxy') }}</option>
        </select>
    </label>
    <label>{{ __('Comentario') }}<input name="comment" value="{{ $record['comment'] ?? '' }}" maxlength="500"></label>
    <label>{{ __('Etiquetas, separadas por comas') }}<input name="tags" value="{{ implode(', ', $record['tags'] ?? []) }}" placeholder="{{ __('equipo:web, ambiente:produccion') }}" maxlength="1200"></label>
</div>
