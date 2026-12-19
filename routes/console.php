<?php

use App\Models\HostedSite;
use App\Models\StorefrontOrder;
use App\Services\DomainRegistration;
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

Schedule::call(function (DomainRegistration $registration): void {
    StorefrontOrder::where('status', 'paid')->whereNotNull('registrar_domain')
        ->whereIn('domain_settings->state', ['submitting', 'registering', 'updating', 'sync'])
        ->where('updated_at', '>', now()->subDay())->orderBy('updated_at')->limit(10)->get()
        ->each(fn (StorefrontOrder $order): string => $registration->run($order, 'sync'));
})->name('hostino:sync-registrations')->everyMinute()->withoutOverlapping();
