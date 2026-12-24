<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminHealthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DnsController;
use App\Http\Controllers\DomainPanelController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HostingController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\SiteFilesController;
use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\TrustRequestController;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/language', function (Request $request): RedirectResponse {
    $choice = $request->validate(['language' => 'required|in:auto,en,es'])['language'];
    $path = $request->string('path')->toString();
    abort_unless(preg_match('~^/(?!/)[^\\\\\r\n]*$~D', $path) === 1, 400);
    $response = redirect()->to($path);

    return $choice === 'auto' ? $response->withoutCookie('hostino_language')
        : $response->withCookie(cookie('hostino_language', $choice, 525600));
})->name('language');

Route::view('/', 'home')->name('home');
Route::view('/hosting', 'hosting-plans')->name('hosting.plans');
Route::view('/dominios', 'domains')->name('domains');
Route::get('/dominios/buscar', [StorefrontController::class, 'search'])->middleware('throttle:40,1')->name('storefront.search');
Route::post('/carrito/dominio', [StorefrontController::class, 'select'])->middleware('throttle:20,1')->name('storefront.select');
Route::get('/carrito/hosting', [StorefrontController::class, 'plan'])->name('storefront.plan');
Route::post('/carrito/hosting', [StorefrontController::class, 'choosePlan'])->name('storefront.choose-plan');
Route::get('/checkout', [StorefrontController::class, 'review'])->name('storefront.review');
Route::middleware('auth')->group(function (): void {
    Route::post('/dashboard/account/password', [AccountController::class, 'updatePassword'])
        ->middleware('throttle:5,1,password')->name('account.password');
    Route::get('/dashboard/account/{section}', [DashboardController::class, 'account'])
        ->whereIn('section', ['billing', 'invoices', 'profile', 'email', 'migration', 'dns', 'platform', 'nameservers'])
        ->middleware('throttle:40,1,account-console')->name('dashboard.account');
    Route::post('/dashboard/transfer-check', [DashboardController::class, 'transferCheck'])
        ->middleware('throttle:5,1,transfer-check')->name('dashboard.transfer-check');
    Route::get('/dashboard/domains/{order}/{tab?}', [DomainPanelController::class, 'show'])
        ->whereUlid('order')->whereIn('tab', ['domain', 'products', 'access', 'dns'])->name('dashboard.domain');
    Route::post('/dashboard/domains/{order}/{tab}', [DomainPanelController::class, 'update'])
        ->whereUlid('order')->whereIn('tab', ['domain', 'products', 'access', 'dns'])
        ->middleware('throttle:40,1,domain-panel')->name('dashboard.domain.update');
    Route::get('/acceso/{ticket}', [HostingController::class, 'open'])->where('ticket', '[a-f0-9]{64}')->middleware('throttle:30,1')->name('hosting.open');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/dashboard/hosting/files', SiteFilesController::class)->middleware('throttle:60,1,site-files')->name('hosting.files');
    Route::post('/dashboard/hosting/select', [HostingController::class, 'select'])->name('hosting.select');
    Route::post('/dashboard/hosting/link', [HostingController::class, 'link'])->middleware('throttle:10,1,link-order')->name('hosting.link');
    Route::get('/dashboard/hosting', [HostingController::class, 'show'])->name('hosting.show');
    Route::redirect('/activacion', '/dashboard/hosting');
    Route::post('/dashboard/hosting/checkout', [HostingController::class, 'checkout'])->middleware('throttle:10,1')->name('hosting.checkout');
    Route::post('/dashboard/billing/portal', [HostingController::class, 'manage'])->middleware('throttle:10,1')->name('hosting.manage');
    Route::post('/activacion', [HostingController::class, 'checkout'])->middleware('throttle:10,1');
    Route::post('/gestionar', [HostingController::class, 'manage'])->middleware('throttle:10,1');
    Route::get('/dashboard/domains', [DashboardController::class, 'domains'])->name('dashboard.domains');
    Route::prefix('/dashboard/domains/dns')->name('dashboard.dns.')->middleware('throttle:30,1,dns-console')->group(function (): void {
        Route::get('/', [DnsController::class, 'index'])->name('index');
        Route::post('/', [DnsController::class, 'store'])->name('store');
        Route::post('/connect', [DnsController::class, 'connectSite'])->name('connect');
        Route::get('/settings', [DnsController::class, 'settings'])->name('settings');
        Route::get('/analytics', [DnsController::class, 'analytics'])->name('analytics');
        Route::post('/settings', [DnsController::class, 'saveSettings'])->name('settings.update');
        Route::get('/export', [DnsController::class, 'export'])->name('export');
        Route::post('/import', [DnsController::class, 'import'])->middleware('throttle:3,1,dns-import')->name('import');
        Route::patch('/{record}', [DnsController::class, 'update'])->where('record', '[a-f0-9]{32}')->name('update');
        Route::delete('/{record}', [DnsController::class, 'destroy'])->where('record', '[a-f0-9]{32}')->name('destroy');
    });
    Route::get('/admin', [AdminHealthController::class, 'index'])->name('admin.health');
    Route::post('/admin/health', [AdminHealthController::class, 'refresh'])->middleware('throttle:3,1,admin-health')->name('admin.health.refresh');
    Route::post('/checkout', [StorefrontController::class, 'checkout'])->middleware('throttle:8,1')->name('storefront.checkout');
    Route::get('/pedidos/{order}', [StorefrontController::class, 'order'])->whereUlid('order')->name('storefront.order');
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
});
Route::middleware('guest')->group(function (): void {
    Route::controller(GoogleAuthController::class)->prefix('auth/google')->middleware('throttle:15,1')->group(function (): void {
        Route::post('/', 'start')->name('google.start');
        Route::get('/callback', 'callback')->name('google.callback');
        Route::get('/confirm', 'confirm')->name('google.confirm');
        Route::post('/link', 'confirmLink')->middleware('throttle:5,1,google-link')->name('google.link');
        Route::post('/confirm', 'register')->name('google.register');
    });
    Route::post('/checkout/cuenta', [StorefrontController::class, 'account'])->name('storefront.account');
    Route::view('/login', 'account-access', ['registering' => false])->name('login');
    Route::view('/register', 'account-access', ['registering' => true])->name('register');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:5,1')->name('register.submit');
});
Route::view('/ayuda', 'help')->name('help');
Route::view('/epic', 'epic')->name('epic');
Route::view('/privacy', 'privacy')->middleware('cache.headers:no_store')->name('privacy');
Route::view('/security', 'security')->middleware('cache.headers:no_store')->name('security');
Route::view('/terms', 'terms')->name('terms');
Route::view('/trademark', 'trademark')->name('trademark');
Route::view('/privacy/choices', 'privacy-choices')->name('privacy.choices');
Route::post('/privacy', [TrustRequestController::class, 'privacy'])->middleware('throttle:5,10')->name('privacy.submit');
Route::post('/security', [TrustRequestController::class, 'security'])->middleware('throttle:5,10')->name('security.submit');

Route::middleware('guest')->controller(PasswordRecoveryController::class)->group(function (): void {
    Route::get('/forgot-password', 'show')->name('password.request');
    Route::post('/forgot-password', 'send')->middleware('throttle:5,10,password-email')->name('password.email');
    Route::get('/reset-password/{token}', 'show')->where('token', '[a-f0-9]{64}')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,10,password-reset')->name('password.update');
});
