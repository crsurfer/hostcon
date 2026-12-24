<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use App\Services\Billing;
use App\Services\CloudflareDns;
use App\Services\CloudflareRegistrar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        return $this->page($request, 'dashboard');
    }

    public function domains(Request $request): Response
    {
        return $this->page($request, 'dashboard-domains');
    }

    public function account(Request $request, string $section, CloudflareDns $dns, CloudflareRegistrar $registrar): Response
    {
        if (in_array($section, ['platform', 'nameservers'], true)) {
            abort_unless($request->user()->isPlatformAdmin(), 403);
            $data = compact('section');
            try {
                $zone = $dns->platformZone();
                $data['zone'] = $zone;
                if ($section === 'platform') {
                    $data['listing'] = $dns->records($zone['id'], max(1, $request->integer('page', 1)));
                } else {
                    $data['dnssec'] = $dns->dnssec($zone['id']);
                }
            } catch (HttpException $error) {
                $data['warning'] = $error->getMessage();
            }

            return response()->view('platform-dns', $data)->header('Cache-Control', 'no-store');
        }

        $data = ['section' => $section, 'canCheck' => $registrar->configured(true)];
        if ($section === 'migration' && $request->filled('domain')) {
            $domain = strtolower(rtrim($request->string('domain')->toString(), '.'));
            if (! str_contains($domain, '.') || filter_var($domain, FILTER_VALIDATE_IP) || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
                $data['warning'] = 'Escribí un dominio sin https:// ni rutas.';
            } else {
                try {
                    $data['publicRecords'] = $dns->publicRecords($domain);
                } catch (HttpException $error) {
                    $data['warning'] = $error->getMessage();
                }
            }
        }
        if ($section === 'invoices' && $request->filled('order')) {
            $order = StorefrontOrder::query()->where('user_id', $request->user()->id)->where('status', 'paid')
                ->whereNotNull('stripe_subscription_id')->findOrFail($request->string('order')->toString());
            $data['selected'] = $order;
            try {
                $data['invoices'] = app(Billing::class)->stripe()->invoices->all([
                    'subscription' => $order->stripe_subscription_id, 'limit' => 100,
                ])->data;
            } catch (ApiErrorException|HttpException) {
                $data['warning'] = 'Stripe no pudo devolver las facturas. Volvé a intentar más tarde.';
            }
        }

        return $this->page($request, 'account', $data);
    }

    public function transferCheck(Request $request, CloudflareRegistrar $registrar): RedirectResponse
    {
        $zone = ManagedDnsZone::query()->where('user_id', $request->user()->id)->findOrFail($request->string('zone')->toString());
        $code = (string) $request->string('auth_code');
        abort_unless(CloudflareDns::isCustomerDomain($zone->managed_domain) && strlen($code) <= 512, 422);
        try {
            $eligible = $registrar->transferCheck($zone->managed_domain, $code);
            $message = $eligible ? 'El dominio es elegible. No se inició la transferencia.' : 'El dominio no es elegible. Revisá el bloqueo y el código con tu registrador.';
        } catch (HttpException $error) {
            $message = $error->getMessage();
        }

        return to_route('dashboard.account', 'migration')->with('transfer_status', $zone->managed_domain.' · '.__($message));
    }

    private function page(Request $request, string $view, array $data = []): Response
    {
        $site = $request->session()->has('hosting.site_id') ? HostedSite::forAccount($request)->find($request->session()->get('hosting.site_id')) : null;
        $userId = $request->user()?->getKey();
        $showPlatform = $request->user()?->isPlatformAdmin() ?? false;
        $purchases = StorefrontOrder::query()->where('user_id', $userId);
        if ($userId && $view === 'dashboard' && ! $site) {
            $data['orderCount'] = $purchases->count();
        } elseif (in_array($data['section'] ?? null, ['billing', 'invoices'], true)) {
            if ($data['section'] === 'invoices') {
                $purchases->where('status', 'paid')->whereNotNull('stripe_subscription_id');
            }
            $data['orders'] = $purchases->latest()->orderByDesc('id')->paginate(25)->withQueryString();
        }

        $showDomains = $view === 'dashboard-domains' || ($view === 'dashboard' && ! $site);
        $domains = $showDomains ? StorefrontOrder::query()->where('status', 'paid')->whereRaw('substr(stripe_session_id,1,8) = ?', ['cs_test_'])
            ->where(function (Builder $query) use ($userId): void {
                $query->where('domain_owner_id', $userId)
                    ->orWhere(fn (Builder $original): Builder => $original->whereNull('domain_owner_id')->where('user_id', $userId))
                    ->orWhereIn('id', DB::table('sandbox_domain_access')->select('order_id')->where('user_id', $userId)
                        ->where(fn (\Illuminate\Database\Query\Builder $access): \Illuminate\Database\Query\Builder => $access->whereNull('expires_at')->orWhere('expires_at', '>', now())));
            })->orderBy('domain')->orderBy('id')->paginate(25, ['*'], 'domains')->withQueryString() : collect();
        $zones = $showDomains || in_array($data['section'] ?? null, ['dns', 'email', 'migration'], true)
            ? ManagedDnsZone::query()->where('user_id', $request->user()->getKey())->orderBy('managed_domain')->paginate(25, ['*'], 'zones')->withQueryString()
            : collect();

        return response()->view($view, $data + compact('showPlatform', 'site', 'zones', 'domains'))
            ->header('Cache-Control', 'no-store');
    }
}
