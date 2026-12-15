<?php

namespace App\Http\Controllers;

use App\Services\EndpointHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

final class AdminHealthController extends Controller
{
    public function index(Request $request, EndpointHealth $health): Response
    {
        $this->authorizeAdmin($request);
        $routes = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($route): bool => $route->getName() === 'storage.local.upload' || $route->getName() === 'storage.local')
            ->sortBy(fn ($route) => $route->uri());

        return response()->view('admin-health', ['routes' => $routes, 'report' => $health->latest()])
            ->header('Cache-Control', 'no-store');
    }

    public function refresh(Request $request, EndpointHealth $health): RedirectResponse
    {
        $this->authorizeAdmin($request);
        $health->run();

        return redirect()->route('admin.health');
    }

    private function authorizeAdmin(Request $request): void
    {
        $admin = config('hostcon.admin_user_id');
        abort_unless(filled($admin) && (string) $request->user()?->getKey() === (string) $admin, 403);
    }
}
