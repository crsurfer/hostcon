<form method="POST" action="{{ route('dashboard.dns.settings.update', $params) }}" class="dns-setting-row">
    @csrf
    <input type="hidden" name="site_id" value="{{ $site->getKey() }}">
    <input type="hidden" name="setting" value="{{ $setting }}">
    <label>{{ $label }}
        <select name="value">
            @foreach (($values ?? ['0' => __('Desactivado'), '1' => __('Activado')]) as $value => $name)
                <option value="{{ $value }}" @selected((string) $value === $current)>{{ $name }}</option>
            @endforeach
        </select>
    </label>
    <label><input type="checkbox" name="confirmed" required> {{ __('Confirmo el cambio') }}</label>
    <button class="dns-secondary" type="submit">{{ __('Guardar') }}</button>
</form>
