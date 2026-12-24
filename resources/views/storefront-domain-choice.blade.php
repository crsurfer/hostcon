@if ($entry['available'])
    <div class="domain-choice">
        <div>
            <strong>US${{ number_format($entry['initial'] / 100, 2) }}</strong>
            <small>{{ __('Primer año · Renueva por US$') }}{{ number_format($entry['renewal'] / 100, 2) }}{{ __('/año') }}</small>
        </div>
        <form method="POST" action="{{ route('storefront.select') }}">
            @csrf
            <input type="hidden" name="domain" value="{{ $entry['name'] }}">
            <button class="button" type="submit" aria-label="{{ __('Elegir dominio') }} {{ $entry['name'] }}">{{ __('Elegir dominio') }}</button>
        </form>
    </div>
@else
    <span class="domain-unavailable">{{ __('Sin disponibilidad para registro') }}</span>
@endif
