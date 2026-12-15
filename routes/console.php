<?php

use App\Models\HostedSite;
use App\Services\MysiteBridge;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::command('hostino:health')->everyFiveMinutes()->withoutOverlapping();

Schedule::call(function (MysiteBridge $bridge): void {
    DB::table('hosting_handoffs')->where('expires_at', '<=', now())->delete();
    HostedSite::query()->whereColumn('delivered_revision', '<', 'revision')->eachById(function (HostedSite $site) use ($bridge): void {
        try {
            $bridge->notify($site);
        } catch (HttpClientException $exception) {
            report($exception);
        }
    });
})->name('hostcon:reconcile')->everyMinute()->withoutOverlapping();
