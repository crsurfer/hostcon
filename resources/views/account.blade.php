@extends('console-layout')
@php($title = ['profile'=>'Configuración','billing'=>'Facturación','invoices'=>'Facturación','email'=>'Correo','migration'=>'Migrar dominio','dns'=>'Zonas DNS'][$section])
@section('title',$title.' · Hostino')
@section('content')
    <h1>{{ $title }}</h1>
    @switch($section)
        @case('profile')
            <p>Datos de tu cuenta y preferencias de este navegador.</p>
            <section class="dm-section">
                <div class="dm-row"><strong>Nombre</strong>{{ auth()->user()->name }}</div>
                <div class="dm-row"><strong>Correo</strong>{{ auth()->user()->email }}</div>
                <div class="dm-row"><strong>Cuenta creada</strong>{{ auth()->user()->created_at?->format('d/m/Y') ?? '—' }}</div>
                <div class="dm-row"><strong>Apariencia</strong>
                    <div data-theme-picker class="switch">
                        @foreach(['light'=>'Claro','dark'=>'Oscuro','system'=>'Sistema'] as $value=>$label)
                            <button data-theme-choice="{{ $value }}">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </section>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="dns-secondary">Cerrar sesión</button></form>
            @break
        @case('billing')
        @case('invoices')
            <p>Consultá tus planes, pedidos y comprobantes de Stripe.</p>
            <nav class="switch">
                <a href="{{ route('dashboard.account','billing') }}">Planes y pedidos</a>
                <a href="{{ route('dashboard.account','invoices') }}">Facturas</a>
            </nav>
            @if($section === 'billing')
                <div class="dns-actions">
                    <input data-filter type="search" placeholder="Buscar dominio" aria-label="Buscar dominio">
                    <select data-status aria-label="Estado del pago"><option value="">Todos los estados</option><option value="paid">Pagado</option><option value="pending">Pendiente</option><option value="expired">Vencido</option></select>
                </div>
                <div class="dns-table payments">
                    <table>
                        <thead><tr><th>Dominio</th><th>Fecha</th><th>Hosting</th><th>Total inicial</th><th>Pago</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($orders as $purchase)
                                <tr data-row="{{ $purchase->status }}"><td data-label="Dominio">{{ $purchase->domain }}</td><td data-label="Fecha">{{ $purchase->created_at->format('d/m/Y') }}</td>
                                    <td data-label="Hosting">{{ $purchase->interval === 'yearly' ? 'Anual' : 'Mensual' }}</td><td data-label="Total inicial">US${{ number_format($purchase->total_cents / 100,2) }}</td>
                                    <td data-label="Pago">{{ match ($purchase->status) {'paid'=>'Pago de prueba confirmado','expired'=>'Sesión vencida',default=>'Pago pendiente'} }}</td>
                                    <td><a href="{{ route('storefront.order',$purchase) }}">Ver pedido</a></td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p data-empty @if($orders->isNotEmpty()) hidden @endif>Sin pedidos para mostrar.</p>
                @if($site)<a class="text-link" href="{{ route('hosting.show') }}">Gestionar suscripción de hosting</a>@endif
            @else
                <p>Elegí un pedido para consultar sus facturas de prueba. No generan cargos reales.</p>
                @forelse($orders->where('status','paid')->whereNotNull('stripe_subscription_id') as $purchase)
                    <div class="dm-row">{{ $purchase->domain }} · {{ $purchase->created_at->format('d/m/Y') }}
                        <a class="dns-secondary" href="{{ route('dashboard.account',['section'=>'invoices','order'=>$purchase->id]) }}">Ver facturas</a>
                    </div>
                @empty
                    <p class="dns-notice">Todavía no hay suscripciones con facturas.</p>
                @endforelse
                @isset($warning)<p class="dns-notice" role="alert">{{ $warning }}</p>@endisset
                @isset($invoices)
                    <h2>{{ $selected->domain }}</h2>
                    @forelse($invoices as $invoice)
                        <div class="dm-row">
                            <span>{{ $invoice->number }} · {{ strtoupper($invoice->currency) }} {{ number_format($invoice->total / 100,2) }} · {{ $invoice->status }}</span>
                            @if($invoice->hosted_invoice_url)<a class="dns-secondary" href="{{ $invoice->hosted_invoice_url }}" rel="noreferrer" target="_blank">Abrir en Stripe ↗</a>@endif
                        </div>
                    @empty
                        <p>Stripe todavía no emitió facturas para este pedido.</p>
                    @endforelse
                @endisset
            @endif
            @break
        @case('email')
            <p>Usá tu cuenta de Google para leer el correo o configurar Google Workspace.</p>
            <div class="dm-row"><div><h2>Gmail</h2><p>Abrí tu bandeja de entrada en otra pestaña.</p></div><a class="button" href="https://mail.google.com/" target="_blank" rel="noreferrer">Abrir Gmail ↗</a></div>
            <div class="dm-row"><div><h2>Google Workspace</h2><p>Para recibir correo en tu dominio necesitás una cuenta de Workspace y sus registros MX.</p></div><a class="dns-secondary" href="https://admin.google.com/" target="_blank" rel="noreferrer">Administrar Workspace ↗</a></div>
            @foreach ($zones as $item)
                <div class="dm-row">{{ $item->managed_domain }}<a href="{{ route('dashboard.dns.index',['zone'=>$item->id,'type'=>'MX']) }}">Ver registros MX</a></div>
            @endforeach
            @break
        @case('dns')
            <p>Elegí una zona verificada para consultar sus registros, nameservers y ajustes de seguridad.</p>
            @if((string) auth()->id() === (string) config('hostcon.admin_user_id'))
                <div class="dm-row"><div><h2>hostino.co</h2><p>Plataforma · Solo lectura</p></div>
                    <div class="dns-actions"><a href="{{ route('dashboard.account','platform') }}">Registros</a><a href="{{ route('dashboard.account','nameservers') }}">Nameservers</a></div>
                </div>
            @endif
            @forelse($zones as $item)
                <div class="dm-row"><h2>{{ $item->managed_domain }}</h2>
                    <div class="dns-actions">
                        @foreach(['index'=>'Registros','analytics'=>'Analítica','settings'=>'Nameservers y ajustes'] as $key=>$label)
                            <a href="{{ route('dashboard.dns.'.$key,['zone'=>$item->id]) }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            @empty
                <p class="dns-notice">No tenés zonas de cliente vinculadas. Un pago de prueba no habilita cambios en DNS reales.</p>
            @endforelse
            <a class="dns-secondary" href="{{ route('dashboard.account','migration') }}">Migrar dominio</a>
            @break
        @case('migration')
            <p>Podés mover el DNS y mantener la renovación con tu registrador actual.</p>
            <form class="dns-actions" method="GET" action="{{ route('dashboard.account','migration') }}">
                <input type="search" name="domain" placeholder="tudominio.com" aria-label="Dominio a migrar" value="{{ request()->string('domain') }}" required maxlength="253">
                <button class="button">Revisar DNS actual</button>
            </form>
            @isset($warning)<p role="alert" class="dns-notice">{{ $warning }}</p>@endisset
            @isset($publicRecords)
                <div class="dns-table"><table>
                    <caption>Consulta pública de la raíz de {{ request()->string('domain') }}. No reemplaza la copia completa de tu zona.</caption>
                    <thead><tr><th>Tipo</th><th>Valor actual</th></tr></thead>
                    <tbody>@foreach($publicRecords as $type=>$values)
                        <tr><td>{{ $type }}</td><td>{{ implode(' · ', $values) ?: 'Sin registros' }}</td></tr>
                    @endforeach</tbody>
                </table></div>
            @endisset
            <section class="dm-section">
                <div class="dm-row"><div><h2>1. Verificá el dominio</h2><p>Solicitá la vinculación a soporte. Conservá el DNS actual y exportá una copia en formato BIND.</p></div><a class="dns-secondary" href="{{ route('help') }}#dominios">Ayuda con dominios</a></div>
                <div class="dm-row"><div><h2>2. Importá los registros</h2><p>Revisá el sitio, el correo y los registros de verificación antes de cambiar de servidores.</p></div></div>
                @forelse($zones as $item)
                    <div class="dm-row"><strong>{{ $item->managed_domain }}</strong>
                        <div class="dns-actions"><a class="dns-secondary" href="{{ route('dashboard.dns.index',['zone'=>$item->id]) }}#dns-import">Importar BIND</a>
                            <a href="{{ route('dashboard.dns.settings',['zone'=>$item->id]) }}">Ver nameservers</a></div>
                    </div>
                @empty
                    <p>Todavía no hay zonas verificadas para importar.</p>
                @endforelse
                <div class="dm-row"><div><h2>3. Actualizá los nameservers</h2><p>En tu registrador, reemplazá los servidores anteriores por los asignados a tu zona. Si usás DNSSEC, coordiná el cambio de los registros DS antes de delegar.</p></div></div>
            </section>
            <h2>Transferir el registro</h2>
            @if(session('transfer_status'))<p role="status" class="dns-notice">{{ session('transfer_status') }}</p>@endif
            @if($canCheck && $zones->isNotEmpty())
                <form class="trust-form" action="{{ route('dashboard.transfer-check') }}" method="POST">
                    @csrf
                    <label>Dominio<select name="zone">@foreach($zones as $item)<option value="{{ $item->id }}">{{ $item->managed_domain }}</option>@endforeach</select></label>
                    <label>Código de autorización del registrador (excepto .uk)<input name="auth_code" autocomplete="off" type="password" maxlength="512"></label>
                    <button class="button">Consultar elegibilidad</button>
                    <p>La consulta no transfiere el dominio ni genera cargos.</p>
                </form>
            @else
                <p>Las transferencias requieren una zona verificada y acceso al registrador en producción. La consulta aún no está habilitada.</p>
            @endif
            @break
    @endswitch
@endsection
