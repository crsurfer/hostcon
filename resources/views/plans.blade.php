<div class="plans">
    <section class="plan">
        <h2>Mensual</h2>
        <p class="price">US${{ number_format(config('hostcon.monthly') / 100, 2, '.', '') }} <span>al mes</span></p>
        <p>Cobro y renovación cada mes.</p>
        @if ($monthlyAvailable ?? false)
            <button form="hosting-payment" class="button" name="interval" value="monthly">Elegir mensual</button>
        @endif
    </section>
    <section class="plan">
        <h2>Anual</h2>
        <p class="price">US${{ number_format(config('hostcon.first_year') / 100, 2, '.', '') }} <span>el primer año</span></p>
        <p>Un pago al año. Renueva por US${{ number_format(config('hostcon.yearly') / 100, 2, '.', '') }} al año.</p>
        @if ($yearlyAvailable ?? false)
            <button form="hosting-payment" class="button" name="interval" value="yearly">Elegir anual</button>
        @endif
    </section>
</div>
