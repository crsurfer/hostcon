<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DnsController;
use App\Http\Controllers\HostingController;
use App\Http\Controllers\TrustRequestController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::view('/hosting', 'hosting-plans')->name('hosting.plans');
Route::view('/dominios', 'domains')->name('domains');
Route::view('/ayuda', 'help')->name('help');
Route::view('/epic', 'epic')->name('epic');
Route::view('/privacy', 'privacy')->middleware('cache.headers:no_store')->name('privacy');
Route::view('/security', 'security')->middleware('cache.headers:no_store')->name('security');
Route::view('/terms', 'terms')->name('terms');
Route::view('/trademark', 'trademark')->name('trademark');
Route::view('/privacy/choices', 'privacy-choices')->name('privacy.choices');
Route::post('/privacy', [TrustRequestController::class, 'privacy'])->middleware('throttle:5,10')->name('privacy.submit');
Route::post('/security', [TrustRequestController::class, 'security'])->middleware('throttle:5,10')->name('security.submit');
Route::get('/acceso/{ticket}', [HostingController::class, 'open'])->where('ticket', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('hosting.open');
Route::get('/dashboard', DashboardController::class)->name('dashboard');
Route::get('/dashboard/hosting', [HostingController::class, 'show'])->name('hosting.show');
Route::redirect('/activacion', '/dashboard/hosting');
Route::post('/dashboard/hosting/checkout', [HostingController::class, 'checkout'])->middleware('throttle:10,1')->name('hosting.checkout');
Route::post('/dashboard/billing/portal', [HostingController::class, 'manage'])->middleware('throttle:10,1')->name('hosting.manage');
Route::post('/activacion', [HostingController::class, 'checkout'])->middleware('throttle:10,1');
Route::post('/gestionar', [HostingController::class, 'manage'])->middleware('throttle:10,1');
Route::get('/dashboard/domains', [DashboardController::class, 'domains'])->name('dashboard.domains');
Route::prefix('/dashboard/domains/dns')->name('dashboard.dns.')->middleware('throttle:30,1')->group(function (): void {
    Route::get('/', [DnsController::class, 'index'])->name('index');
    Route::post('/', [DnsController::class, 'store'])->name('store');
    Route::patch('/{record}', [DnsController::class, 'update'])->where('record', '[a-f0-9]{32}')->name('update');
    Route::delete('/{record}', [DnsController::class, 'destroy'])->where('record', '[a-f0-9]{32}')->name('destroy');
});
