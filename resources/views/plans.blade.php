@php
    $monthly = config('hostcon.monthly');
    $firstYear = config('hostcon.first_year');
    $savings = $monthly * 12 - $firstYear;
@endphp

<div class="plans">
    @foreach (['yearly' => __('Anual'), 'monthly' => __('Mensual')] as $interval => $label)
        @php($annual = $interval === 'yearly')
        <article @class(['plan', 'plan-annual' => $annual])>
            <div class="plan-title">
                <h3>{{ $label }}</h3>
                @if ($annual)
                    <span class="plan-badge" lang="en">Preferred</span>
                @endif
            </div>
            <p class="price">US${{ number_format(($annual ? $firstYear / 12 : $monthly) / 100, 2) }} <span>{{ __('al mes') }}{{ $annual ? __(' el primer año') : '' }}</span></p>
            <div class="plan-terms">
                @if ($annual)
                    <p><strong>{{ __('Un solo pago de US$') }}{{ number_format($firstYear / 100, 2) }}</strong> {{ __('por 12 meses.') }}</p>
                    <p>{{ __('Renueva por US$') }}{{ number_format(config('hostcon.yearly') / 100, 2) }} {{ __('al año.') }}</p>
                @else
                    <p><strong>{{ __('Un pago por mes, sin adelantar el año.') }}</strong></p>
                    <p>{{ __('Renueva por US$') }}{{ number_format($monthly / 100, 2) }} {{ __('al mes.') }}</p>
                @endif
            </div>
            @if ($annual && $savings > 0)
                <p class="plan-saving">{{ __('Ahorrás US$') }}{{ number_format($savings / 100, 2) }} {{ __('el primer año frente al pago mensual.') }}</p>
            @endif
            @if ($compact ?? false)
                <a class="comparison-link" href="{{ route('hosting.plans') }}#planes">{{ __('Ver plan') }} {{ strtolower($label) }}</a>
            @else
                <ul class="plan-features">
                    <li><strong>@include('hosting-inclusions')</strong></li>
                    <li>{{ __('Dirección web incluida') }}</li>
                    <li>{{ __('Conexión de un dominio propio') }}</li>
                </ul>
                @if ($annual ? ($yearlyAvailable ?? false) : ($monthlyAvailable ?? false))
                    <button form="hosting-payment" class="button" name="interval" value="{{ $interval }}">{{ __('Elegir') }} {{ strtolower($label) }}</button>
                @endif
            @endif
        </article>
    @endforeach
</div>
@unless ($compact ?? false)
    <div class="hosting-benefits">
        <div>
            @include('nav-icon', ['icon' => 'server'])
            <h3>{{ __('Archivos cifrados y protegidos') }}</h3>
            <p>{{ __('Cloud9 cifra tus archivos al guardarlos y distribuye los datos entre varios centros para protegerlos si falla un disco.') }}</p>
        </div>
        <div>
            @include('nav-icon', ['icon' => 'globe'])
            <h3>{{ __('Carga más rápida') }}</h3>
            <p>{{ __('Cloud9 guarda copias temporales de tus páginas e imágenes cerca de tus visitantes para que carguen más rápido.') }}</p>
        </div>
    </div>
@endunless
