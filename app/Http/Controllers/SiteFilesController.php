<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Services\MysiteBridge;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class SiteFilesController extends Controller
{
    public function __invoke(Request $request, MysiteBridge $bridge): Response
    {
        $site = HostedSite::selected($request);
        abort_unless($site->hasPaidHosting(), 403);
        $page = max(1, min(100000, $request->integer('page', 1)));
        $inventory = $bridge->inventory($site, $page);
        abort_unless(is_array($inventory['files'] ?? null) && is_int($inventory['used'] ?? null)
            && is_int($inventory['quota'] ?? null) && $inventory['quota'] > 0, 502);
        foreach ($inventory['files'] as $file) {
            abort_unless(Str::isUlid($file['id'] ?? '') && is_string($file['name'] ?? null) && is_int($file['size'] ?? null), 502);
        }
        $base = rtrim(config('hostcon.mysite_url'), '/').'/sites/'.$site->getKey();

        return response()->view('site-files', compact('site', 'page', 'inventory', 'base'))->header('Cache-Control','private, no-store');
    }
}
