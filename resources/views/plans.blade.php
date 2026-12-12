<div class="plans">
    <section class="plan">
        <h2>Mensual</h2>
        <p class="price">US${{ number_format(config('hostcon.monthly') / 100, 2, '.', '') }} al mes</p>
        <p>Cobro mensual. Incluye la dirección web de tu sitio.</p>
        @if (isset($site) && $checkoutAvailable)
            <button form="hosting-payment" class="button" name="interval" value="monthly">Elegir mensual</button>
        @endif
    </section>
    <section class="plan">
        <h2>Anual</h2>
        <p class="price">US${{ number_format(config('hostcon.first_year') / 100, 2, '.', '') }} el primer año</p>
        <p>Pago anual. Renueva por US${{ number_format(config('hostcon.yearly') / 100, 2, '.', '') }} al año.</p>
        @if (isset($site) && $checkoutAvailable && $yearlyAvailable)
            <button form="hosting-payment" class="button" name="interval" value="yearly">Elegir anual</button>
        @endif
    </section>
</div>
