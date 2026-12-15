<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\StorefrontOrder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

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

        return response()->view($view, ['site' => $site, 'orders' => $orders])->header('Cache-Control', 'no-store');
    }
}
