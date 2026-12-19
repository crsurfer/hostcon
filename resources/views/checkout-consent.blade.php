@php
    $acceptedCart = session('storefront.accepted_cart');
    $accepted = $acceptedCart !== null && $acceptedCart === session('storefront.cart.key');
@endphp
<div class="checkout-consent">
    <label class="checkbox-label">
        <input type="checkbox" name="terms" required @checked(! $errors->has('terms') && old('terms', $accepted))>
        <span>Acepto los <a href="{{ route('terms') }}" target="_blank" rel="noopener">términos y condiciones</a> y leí la <a href="{{ route('privacy') }}" target="_blank" rel="noopener">política de privacidad</a>.</span>
    </label>
    <a class="privacy-settings" href="{{ route('privacy.choices') }}" target="_blank" rel="noopener">Configurar privacidad</a>
</div>
