@if ($entry['available'])
    <div class="domain-choice">
        <div>
            <strong>US${{ number_format($entry['initial'] / 100, 2) }}</strong>
            <small>Primer año · Renueva por US${{ number_format($entry['renewal'] / 100, 2) }}/año</small>
        </div>
        <form method="POST" action="{{ route('storefront.select') }}">
            @csrf
            <input type="hidden" name="domain" value="{{ $entry['name'] }}">
            <button class="button" type="submit" aria-label="Elegir {{ $entry['name'] }}">Elegir dominio</button>
        </form>
    </div>
@else
    <span class="domain-unavailable">Sin disponibilidad para registro</span>
@endif
