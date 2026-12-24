@extends('console-layout')
@php($title = ['profile'=>__('Configuración'),'billing'=>__('Facturación'),'invoices'=>__('Facturación'),'email'=>__('Correo'),'migration'=>__('Migrar dominio'),'dns'=>__('Zonas DNS')][$section])
@section('title',$title.' · Hostino')
@section('content')
    <h1>{{ $title }}</h1>
    @switch($section)
        @case('profile')
            <p>{{ __('Datos de tu cuenta y preferencias de este navegador.') }}</p>
            <section class="dm-section">
                <div class="dm-row"><strong>{{ __('Nombre') }}</strong>{{ auth()->user()->name }}</div>
                <div class="dm-row"><strong>{{ __('Correo') }}</strong>{{ auth()->user()->email }}</div>
                <div class="dm-row"><strong>{{ __('Cuenta creada') }}</strong>{{ auth()->user()->created_at?->format('d/m/Y') ?? '—' }}</div>
                <div class="dm-row"><strong>{{ __('Apariencia') }}</strong>
                    <div data-theme-picker class="switch">
                        @foreach(['light'=>__('Claro'),'dark'=>__('Oscuro'),'system'=>__('Sistema')] as $value=>$label)
                            <button data-theme-choice="{{ $value }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </section>
            <section class="dm-section">
                <h2>{{ __('Acceso') }}</h2>
                <p>{{ auth()->user()->google_id ? __('Google vinculado. También podés usar una contraseña.') : __('Para vincular Google, cerrá sesión y elegí Continuar con Google con este mismo correo.') }}</p>
                @if (session('password_saved'))
                    <p role="status">{{ __('Contraseña guardada. Cerramos las demás sesiones.') }}</p>
                @endif
                <details @if($errors->any()) open @endif>
                    <summary>{{ __('Establecer o cambiar contraseña') }}</summary>
                    @if ($errors->any())
                        <p role="alert">{{ __($errors->first()) }}</p>
                    @endif
                    <form class="trust-form" method="POST" action="{{ route('account.password') }}">
                        @csrf
                        @if (! auth()->user()->google_id || session('google_recent_until', 0) < now()->timestamp)
                            @if (auth()->user()->google_id)
                                <p>{{ __('Si no tenés contraseña o la olvidaste, volvé a entrar con Google y definila acá en los próximos 10 minutos.') }}</p>
                            @endif
                            <label>{{ __('Contraseña actual') }}<input type="password" name="current_password" autocomplete="current-password" required maxlength="72"></label>
                        @endif
                        @include('password-fields')
                        <button class="button">{{ __('Guardar contraseña') }}</button>
                    </form>
                </details>
            </section>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="dns-secondary">{{ __('Cerrar sesión') }}</button></form>
            @break
        @case('billing')
        @case('invoices')
            <p>{{ __('Consultá tus planes, pedidos y comprobantes de Stripe.') }}</p>
            <nav class="switch">
                <a href="{{ route('dashboard.account','billing') }}">{{ __('Planes y pedidos') }}</a>
                <a href="{{ route('dashboard.account','invoices') }}">{{ __('Facturas') }}</a>
            </nav>
            @if($section === 'billing')
                <div class="dns-actions">
                    <input data-filter type="search" placeholder="{{ __('Buscar dominio') }}" aria-label="{{ __('Buscar dominio') }}">
                    <select data-status aria-label="{{ __('Estado del pago') }}"><option value="">{{ __('Todos los estados') }}</option><option value="paid">{{ __('Pagado') }}</option><option value="pending">{{ __('Pendiente') }}</option><option value="expired">{{ __('Vencido') }}</option></select>
                </div>
                <div class="dns-table payments">
                    <table>
                        <thead><tr><th>{{ __('Dominio') }}</th><th>{{ __('Fecha') }}</th><th>Hosting</th><th>{{ __('Total inicial') }}</th><th>{{ __('Pago') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($orders as $purchase)
                                <tr data-row="{{ $purchase->status }}"><td data-label="{{ __('Dominio') }}">{{ $purchase->domain }}</td><td data-label="{{ __('Fecha') }}">{{ $purchase->created_at->format('d/m/Y') }}</td>
                                    <td data-label="Hosting">{{ $purchase->interval === 'yearly' ? __('Anual') : __('Mensual') }}</td><td data-label="{{ __('Total inicial') }}">US${{ number_format($purchase->total_cents / 100,2) }}</td>
                                    <td data-label="{{ __('Pago') }}">{{ match ($purchase->status) {'paid'=>__('Pago de prueba confirmado'),'expired'=>__('Sesión vencida'),default=>__('Pago pendiente')} }}</td>
                                    <td><a href="{{ route('storefront.order',$purchase) }}">{{ __('Ver pedido') }}</a></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p data-empty @if($orders->isNotEmpty()) hidden @endif>{{ __('Sin pedidos para mostrar.') }}</p>
                @if($site)<a class="text-link" href="{{ route('hosting.show') }}">{{ __('Gestionar suscripción de hosting') }}</a>@endif
            @else
                <p>{{ __('Elegí un pedido para consultar sus facturas de prueba. No generan cargos reales.') }}</p>
                @forelse($orders->where('status','paid')->whereNotNull('stripe_subscription_id') as $purchase)
                    <div class="dm-row">{{ $purchase->domain }} · {{ $purchase->created_at->format('d/m/Y') }}
                        <a class="dns-secondary" href="{{ route('dashboard.account',['section'=>'invoices','order'=>$purchase->id]) }}">{{ __('Ver facturas') }}</a>
                    </div>
                @empty
                    <p class="dns-notice">{{ __('Todavía no hay suscripciones con facturas.') }}</p>
                @endforelse
                @isset($warning)<p class="dns-notice" role="alert">{{ __($warning) }}</p>@endisset
                @isset($invoices)
                    <h2>{{ $selected->domain }}</h2>
                    @forelse($invoices as $invoice)
                        <div class="dm-row">
                            <span>{{ $invoice->number }} · {{ strtoupper($invoice->currency) }} {{ number_format($invoice->total / 100,2) }} · {{ $invoice->status }}</span>
                            @if($invoice->hosted_invoice_url)<a class="dns-secondary" href="{{ $invoice->hosted_invoice_url }}" rel="noreferrer" target="_blank">{{ __('Abrir en Stripe ↗') }}</a>@endif
                        </div>
                    @empty
                        <p>{{ __('Stripe todavía no emitió facturas para este pedido.') }}</p>
                    @endforelse
                @endisset
            @endif
            @break
        @case('email')
            <p>{{ __('Usá tu cuenta de Google para leer el correo o configurar Google Workspace.') }}</p>
            <div class="dm-row"><div><h2>Gmail</h2><p>{{ __('Abrí tu bandeja de entrada en otra pestaña.') }}</p></div><a class="button" href="https://mail.google.com/" target="_blank" rel="noreferrer">{{ __('Abrir Gmail ↗') }}</a></div>
            <div class="dm-row"><div><h2>Google Workspace</h2><p>{{ __('Para recibir correo en tu dominio necesitás una cuenta de Workspace y sus registros MX.') }}</p></div><a class="dns-secondary" href="https://admin.google.com/" target="_blank" rel="noreferrer">{{ __('Administrar Workspace ↗') }}</a></div>
            @foreach ($zones as $item)
                <div class="dm-row">{{ $item->managed_domain }}<a href="{{ route('dashboard.dns.index',['zone'=>$item->id,'type'=>'MX']) }}">{{ __('Ver registros MX') }}</a></div>
            @endforeach
            @break
        @case('dns')
            <p>{{ __('Elegí una zona verificada para consultar sus registros, nameservers y ajustes de seguridad.') }}</p>
            @if($showPlatform)
                <div class="dm-row"><div><h2>hostino.co</h2><p>{{ __('Plataforma · Solo lectura') }}</p></div>
                    <div class="dns-actions"><a href="{{ route('dashboard.account','platform') }}">{{ __('Registros') }}</a><a href="{{ route('dashboard.account','nameservers') }}">Nameservers</a></div>
                </div>
            @endif
            @forelse($zones as $item)
                <div class="dm-row"><h2>{{ $item->managed_domain }}</h2>
                    <div class="dns-actions">
                        @foreach(['index'=>__('Registros'),'analytics'=>__('Analítica'),'settings'=>__('Nameservers y ajustes')] as $key=>$label)
                            <a href="{{ route('dashboard.dns.'.$key,['zone'=>$item->id]) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="dns-notice">{{ __('No tenés zonas de cliente vinculadas. Un pago de prueba no habilita cambios en DNS reales.') }}</p>
            @endforelse
            <a class="dns-secondary" href="{{ route('dashboard.account','migration') }}">{{ __('Migrar dominio') }}</a>
            @break
        @case('migration')
            <p>{{ __('Podés mover el DNS y mantener la renovación con tu registrador actual.') }}</p>
            <form class="dns-actions" method="GET" action="{{ route('dashboard.account','migration') }}">
                <input type="search" name="domain" placeholder="{{ __('tudominio.com') }}" aria-label="{{ __('Dominio a migrar') }}" value="{{ request()->string('domain') }}" required maxlength="253">
                <button class="button">{{ __('Revisar DNS actual') }}</button>
            </form>
            @isset($warning)<p role="alert" class="dns-notice">{{ __($warning) }}</p>@endisset
            @isset($publicRecords)
                <div class="dns-table"><table>
                    <caption>{{ __('Consulta pública de la raíz de') }} {{ request()->string('domain') }}{{ __('. No reemplaza la copia completa de tu zona.') }}</caption>
                    <thead><tr><th>{{ __('Tipo') }}</th><th>{{ __('Valor actual') }}</th></tr></thead>
                    <tbody>@foreach($publicRecords as $type=>$values)
                        <tr><td>{{ $type }}</td><td>{{ implode(' · ', $values) ?: __('Sin registros') }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endisset
            <section class="dm-section">
                <div class="dm-row"><div><h2>{{ __('1. Verificá el dominio') }}</h2><p>{{ __('Solicitá la vinculación a soporte. Conservá el DNS actual y exportá una copia en formato BIND.') }}</p></div><a class="dns-secondary" href="{{ route('help') }}#dominios">{{ __('Ayuda con dominios') }}</a></div>
                <div class="dm-row"><div><h2>{{ __('2. Importá los registros') }}</h2><p>{{ __('Revisá el sitio, el correo y los registros de verificación antes de cambiar de servidores.') }}</p></div></div>
                @forelse($zones as $item)
                    <div class="dm-row"><strong>{{ $item->managed_domain }}</strong>
                        <div class="dns-actions"><a class="dns-secondary" href="{{ route('dashboard.dns.index',['zone'=>$item->id]) }}#dns-import">{{ __('Importar BIND') }}</a>
                            <a href="{{ route('dashboard.dns.settings',['zone'=>$item->id]) }}">{{ __('Ver nameservers') }}</a></div>
                    </div>
                @empty
                    <p>{{ __('Todavía no hay zonas verificadas para importar.') }}</p>
                @endforelse
                <div class="dm-row"><div><h2>{{ __('3. Actualizá los nameservers') }}</h2><p>{{ __('En tu registrador, reemplazá los servidores anteriores por los asignados a tu zona. Si usás DNSSEC, coordiná el cambio de los registros DS antes de delegar.') }}</p></div></div>
            </section>
            <h2>{{ __('Transferir el registro') }}</h2>
            @if(session('transfer_status'))<p role="status" class="dns-notice">{{ session('transfer_status') }}</p>@endif
            @if($canCheck && $zones->isNotEmpty())
                <form class="trust-form" action="{{ route('dashboard.transfer-check') }}" method="POST">
                    @csrf
                    <label>{{ __('Dominio') }}<select name="zone">@foreach($zones as $item)<option value="{{ $item->id }}">{{ $item->managed_domain }}</option>@endforeach</select></label>
                    <label>{{ __('Código de autorización del registrador (excepto .uk)') }}<input name="auth_code" autocomplete="off" type="password" maxlength="512"></label>
                    <button class="button">{{ __('Consultar elegibilidad') }}</button>
                    <p>{{ __('La consulta no transfiere el dominio ni genera cargos.') }}</p>
                </form>
            @else
                <p>{{ __('Las transferencias requieren una zona verificada y acceso al registrador en producción. La consulta aún no está habilitada.') }}</p>
            @endif
            @break
    @endswitch
    @isset($orders) @include('page-navigation',['items'=>$orders]) @endisset
    @if(in_array($section,['dns','email','migration'],true)) @include('page-navigation',['items'=>$zones]) @endif
@endsection
