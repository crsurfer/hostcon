<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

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

    private function page(Request $request, string $view): Response
    {
        $site = HostedSite::query()->find($request->session()->get('hosting.site_id', ''));
        $orders = $request->user()
            ? StorefrontOrder::query()->where('user_id', $request->user()->getKey())->latest()->limit(30)->get()
            : collect();
        $userId = $request->user()?->getKey();
        $domains = $userId ? StorefrontOrder::query()->where('status', 'paid')
            ->where(function (Builder $query) use ($userId): void {
                $query->where('domain_owner_id', $userId)
                    ->orWhere(fn (Builder $original): Builder => $original->whereNull('domain_owner_id')->where('user_id', $userId))
                    ->orWhereIn('id', DB::table('sandbox_domain_access')->select('order_id')->where('user_id', $userId)
                        ->where(fn (\Illuminate\Database\Query\Builder $access): \Illuminate\Database\Query\Builder => $access->whereNull('expires_at')->orWhere('expires_at', '>', now())));
            })->orderBy('domain')->get()->filter(fn (StorefrontOrder $order): bool => $order->isSandboxDomain()) : collect();
        $zones = $request->user()
            ? ManagedDnsZone::query()->where('user_id', $request->user()->getKey())->orderBy('managed_domain')->get()
            : collect();

        return response()->view($view, ['site' => $site, 'orders' => $orders, 'zones' => $zones, 'domains' => $domains])->header('Cache-Control', 'no-store');
    }
}
