@php
    $monthly = config('hostcon.monthly');
    $firstYear = config('hostcon.first_year');
    $savings = $monthly * 12 - $firstYear;
@endphp

<div class="plans">
    @foreach (['yearly' => 'Anual', 'monthly' => 'Mensual'] as $interval => $label)
        @php($annual = $interval === 'yearly')
        <article @class(['plan', 'plan-annual' => $annual])>
            <div class="plan-title">
                <h3>{{ $label }}</h3>
                @if ($annual)
                    <span class="plan-badge" lang="en">Preferred</span>
                @endif
            </div>
            <p class="price">US${{ number_format(($annual ? $firstYear / 12 : $monthly) / 100, 2) }} <span>al mes{{ $annual ? ' el primer año' : '' }}</span></p>
            <div class="plan-terms">
                @if ($annual)
                    <p><strong>Un solo pago de US${{ number_format($firstYear / 100, 2) }}</strong> por 12 meses.</p>
                    <p>Renueva por US${{ number_format(config('hostcon.yearly') / 100, 2) }} al año.</p>
                @else
                    <p><strong>Un pago por mes, sin adelantar el año.</strong></p>
                    <p>Renueva por US${{ number_format($monthly / 100, 2) }} al mes.</p>
                @endif
            </div>
            @if ($annual && $savings > 0)
                <p class="plan-saving">Ahorrás US${{ number_format($savings / 100, 2) }} el primer año frente al pago mensual.</p>
            @endif
            @if ($compact ?? false)
                <a class="comparison-link" href="{{ route('hosting.plans') }}#planes">Ver plan {{ strtolower($label) }}</a>
            @else
                <ul class="plan-features">
                    <li><strong>@include('hosting-inclusions')</strong></li>
                    <li>Dirección web incluida</li>
                    <li>Conexión de un dominio propio</li>
                </ul>
                @if ($annual ? ($yearlyAvailable ?? false) : ($monthlyAvailable ?? false))
                    <button form="hosting-payment" class="button" name="interval" value="{{ $interval }}">Elegir {{ strtolower($label) }}</button>
                @endif
            @endif
        </article>
    @endforeach
</div>
@unless ($compact ?? false)
    <div class="hosting-benefits">
        <div>
            @include('nav-icon', ['icon' => 'server'])
            <h3>Archivos cifrados y protegidos</h3>
            <p>Cloud9 cifra tus archivos al guardarlos y distribuye los datos entre varios centros para protegerlos si falla un disco.</p>
        </div>
        <div>
            @include('nav-icon', ['icon' => 'globe'])
            <h3>Carga más rápida</h3>
            <p>Cloud9 guarda copias temporales de tus páginas e imágenes cerca de tus visitantes para que carguen más rápido.</p>
        </div>
    </div>
@endunless
