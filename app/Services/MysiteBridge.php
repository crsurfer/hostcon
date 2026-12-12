<?php

namespace App\Services;

use App\Models\HostedSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

final class MysiteBridge
{
    public function authenticate(Request $request): void
    {
        $secret = (string) config('hostcon.bridge_secret');
        $timestamp = $request->header('X-Hostcon-Time', '');
        $signature = $request->header('X-Hostcon-Signature', '');

        abort_unless(strlen($secret) >= 32 && ctype_digit($timestamp)
            && abs(now()->timestamp - (int) $timestamp) <= 300
            && hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature), 403);
    }

    public function notify(HostedSite $site): void
    {
        $secret = (string) config('hostcon.bridge_secret');
        abort_unless(strlen($secret) >= 32, 503);
        $body = json_encode([
            'site_id' => $site->getKey(),
            'owner_id' => $site->owner_id,
            'status' => $site->status,
            'interval' => $site->interval,
            'revision' => $site->revision,
        ], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;

        Http::withHeaders([
            'X-Hostcon-Time' => $timestamp,
            'X-Hostcon-Signature' => hash_hmac('sha256', $timestamp.'.'.$body, $secret),
        ])->acceptJson()->withoutRedirecting()->timeout(10)->withBody($body, 'application/json')
            ->post(rtrim(config('hostcon.mysite_url'), '/').'/api/hostcon/status')->throwUnlessStatus(204);

        HostedSite::query()->whereKey($site->getKey())->where('revision', $site->revision)
            ->update(['delivered_revision' => $site->revision]);
    }
}
