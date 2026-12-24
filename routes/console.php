<?php

use App\Models\HostedSite;
use App\Services\DomainRegistration;
use App\Services\MysiteBridge;
use App\Services\StorefrontCheckout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Schedule::command('hostino:health')->everyFiveMinutes()->withoutOverlapping();

Schedule::call(function (MysiteBridge $bridge): void {
    DB::table('hosting_handoffs')->where('expires_at', '<=', now())->delete();
    $cursor = Cache::get('hostcon:reconcile-cursor');
    $sites = HostedSite::whereColumn('delivered_revision', '<', 'revision')
        ->when($cursor, fn ($query) => $query->where('id', '>', $cursor))
        ->orderBy('id')->limit(25)->get();
    foreach ($sites as $site) {
        try {
            $bridge->notify($site);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
    Cache::put('hostcon:reconcile-cursor', $sites->count() === 25 ? $sites->last()->id : null, now()->addHour());
})->name('hostcon:reconcile')->everyMinute()->withoutOverlapping();

Schedule::call(function (DomainRegistration $registration): void {
    $registration->reconcileDue();
})->name('hostino:sync-registrations')->everyMinute()->withoutOverlapping();

Schedule::call(function (StorefrontCheckout $checkout): void {
    $checkout->reconcileDueSubscriptions();
})->name('hostino:sync-subscriptions')->everyMinute()->withoutOverlapping();
