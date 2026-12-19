<?php

namespace App\Http\Controllers;

use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use App\Services\CloudflareDns;
use App\Services\CloudflareRegistrar;
use App\Services\DomainRegistration;
use App\Services\SandboxDomain;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DomainPanelController extends Controller
{
    public function __construct(private readonly SandboxDomain $domains, private readonly CloudflareRegistrar $registrar) {}

    public function show(Request $request, StorefrontOrder $order, CloudflareDns $dns, string $tab = 'domain'): Response
    {
        $user = (int) $request->user()->id;
        $role = $this->domains->role($order, $user);
        $invited = in_array($role, ['invite', 'transfer'], true);
        if ($invited) {
            $tab = 'access';
        }
        $zone = $role === 'owner' ? ManagedDnsZone::where('user_id', $user)->where('managed_domain', $order->domain)->first() : null;
        $nameservers = [];
        $zoneError = null;
        if ($zone && $tab === 'dns') {
            try {
                $remote = $dns->zone($zone->cloudflare_zone_id);
                abort_unless(($remote['name'] ?? null) === $order->domain, 409, 'El nombre de la zona no coincide.');
                $nameservers = $remote['name_servers'] ?? [];
            } catch (HttpExceptionInterface $exception) {
                $zoneError = $exception->getMessage();
            }
        }
        $members = $role === 'owner' && $tab === 'access'
            ? $this->domains->access($order)->join('users', 'users.id', '=', 'sandbox_domain_access.user_id')
                ->select(['user_id', 'email', 'role', 'expires_at'])->get() : collect();

        return response()->view('domain-panel', [
            'order' => $order, 'role' => $role, 'tab' => $tab, 'invited' => $invited,
            'members' => $members, 'zone' => $zone, 'nameservers' => $nameservers, 'zoneError' => $zoneError,
            'ready' => $this->registrar->configured() && CloudflareDns::isCustomerDomain($order->domain),
            'state' => $order->domain_settings['state'] ?? 'new',
            'registration' => $order->domain_settings['registration'] ?? [],
        ])->header('Cache-Control', 'no-store');
    }

    public function update(Request $request, StorefrontOrder $order, string $tab, DomainRegistration $registration): RedirectResponse
    {
        $user = (int) $request->user()->id;
        $role = $this->domains->role($order, $user);
        if ($tab === 'access') {
            $message = DB::transaction(function () use ($request, $order): string {
                $current = StorefrontOrder::lockForUpdate()->findOrFail($order->id);

                return $this->domains->change($request, $current);
            });
            if (in_array($request->action, ['decline', 'accept'], true)) {
                return redirect()->route('dashboard.domains')->with('domain_status', $message);
            }
        } else {
            abort_unless($role === 'owner' && $tab === 'domain', 403);
            $request->validate([
                'action' => ['required', 'in:register,sync,renew'],
                'renew' => ['required_if:action,renew', 'boolean'],
            ]);
            $message = $registration->run($order, $request->action, $request->boolean('renew'), $user);
        }

        return redirect()->route('dashboard.domain', [$order, $tab])->with('domain_status', $message);
    }
}
