<?php

use App\Models\HostedSite;
use App\Services\MysiteBridge;
use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function (): void {
    DB::table('hosting_handoffs')->where('expires_at', '<=', now())->delete();
    HostedSite::query()->whereColumn('delivered_revision', '<', 'revision')->each(function (HostedSite $site): void {
        try {
            app(MysiteBridge::class)->notify($site);
        } catch (HttpClientException $exception) {
            report($exception);
        }
    });
})->name('hostcon:reconcile')->everyMinute()->withoutOverlapping();
