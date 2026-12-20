<?php

namespace Tests\Feature;

use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class AccountConsoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_requires_login_even_with_a_hosting_session(): void
    {
        $this->withSession(['hosting.site_id' => 'old-session']);
        foreach (app('router')->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'dashboard')) {
                $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            }
        }

        foreach (['/dashboard', '/dashboard/domains', '/dashboard/hosting', '/dashboard/domains/dns',
            '/dashboard/domains/dns/export', '/dashboard/domains/dns/settings', '/dashboard/account/billing'] as $path) {
            $this->get($path)->assertRedirect(route('login'))->assertDontSee('id="rail"', false);
        }
        $this->getJson('/dashboard')->assertUnauthorized();
        $this->postJson('/dashboard/hosting/checkout')->assertUnauthorized();
        $this->deleteJson('/dashboard/domains/dns/'.str_repeat('a', 32))->assertUnauthorized();
        $this->get(route('login'))->assertOk()->assertDontSee('id="rail"', false);
    }

    public function test_login_returns_to_the_requested_panel_and_logout_revokes_access(): void
    {
        $user = User::factory()->create();
        $this->get('/dashboard/domains')->assertRedirect(route('login'));
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard.domains'));
        $this->get('/dashboard/domains')->assertOk()->assertSee('id="rail"', false);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get('/dashboard/domains')->assertRedirect(route('login'));
    }

    public function test_account_navigation_and_billing_are_private(): void
    {
        $user = User::factory()->create();
        $order = StorefrontOrder::create([
            'user_id' => $user->id, 'domain' => 'estudio.example', 'domain_cents' => 1299, 'renewal_cents' => 1399,
            'interval' => 'yearly', 'hosting_cents' => 7499, 'hosting_renewal_cents' => 8499, 'total_cents' => 8798,
            'status' => 'paid', 'stripe_session_id' => 'cs_test_123', 'checkout_expires_at' => now()->addHour(),
            'stripe_subscription_id' => 'sub_123', 'paid_at' => now(), 'domain_expires_at' => now()->addYear(),
        ]);
        $this->get('/dashboard/account/billing')->assertRedirect();
        $this->actingAs($user);
        foreach (['billing' => '87.98', 'invoices' => 'Ver facturas', 'email' => 'https://mail.google.com/', 'profile' => $user->email, 'dns' => 'No tenés zonas', 'migration' => 'Revisar DNS actual'] as $page => $text) {
            $this->get('/dashboard/account/'.$page)->assertOk()->assertSee($text);

        }

        $this->actingAs(User::factory()->create())->get('/dashboard/account/billing')->assertDontSee($order->domain);
        $this->get('/dashboard/account/invoices?order='.$order->id)->assertNotFound();
    }

    public function test_platform_dns_is_admin_only_and_read_only(): void
    {
        $admin = User::factory()->create();
        config(['hostcon.admin_user_id' => $admin->id, 'hostcon.cloudflare_dns_token' => 'test']);
        Http::preventStrayRequests();
        $zone = ['name' => 'hostino.co', 'id' => str_repeat('a', 32), 'name_servers' => ['a.ns.example', 'b.ns.example']];
        Http::fake([
            '*/zones?*' => Http::response(['success' => true, 'result' => [$zone]]),
            '*/dns_records?*' => Http::response(['success' => true, 'result' => [['name' => 'hostino.co', 'type' => 'A', 'id' => str_repeat('b', 32), 'content' => '192.0.2.1']]]),
            '*/dnssec' => Http::response(['success' => true, 'result' => ['status' => 'active']]),
            '*/zones/'.$zone['id'] => Http::response(['success' => true, 'result' => $zone]),
        ]);
        $this->actingAs(User::factory()->create())->get('/dashboard/account/platform')->assertForbidden();
        $this->get('/dashboard/account/nameservers')->assertForbidden();
        $this->get('/dashboard/domains')->assertDontSee('Plataforma · Solo lectura');
        $this->actingAs($admin)->get('/dashboard/domains')->assertOk()->assertSee('Plataforma · Solo lectura')->assertSee('hostino.co');
        Http::assertNothingSent();
        $this->actingAs($admin)->get('/dashboard/account/platform')->assertOk()->assertSee('192.0.2.1')->assertDontSee('Agregar registro');
        $this->get('/dashboard/account/nameservers')->assertOk()->assertSee('b.ns.example')->assertSee('active');

    }

    public function test_migration_checks_public_records_and_authorized_zone_only(): void
    {
        $user = User::factory()->create();
        $zone = ManagedDnsZone::create(['user_id' => $user->id, 'managed_domain' => 'estudio.example', 'cloudflare_zone_id' => str_repeat('d', 32)]);
        config(['hostcon.registrar_account_id' => str_repeat('a', 32), 'hostcon.registrar_live_token' => 'test']);
        Http::preventStrayRequests();
        Http::fake([
            'https://cloudflare-dns.com/*' => Http::response(['Status' => 0, 'Answer' => [['type' => 2, 'name' => 'estudio.example.', 'data' => 'ns1.example.']]]),
            '*/registrar/domain-transfer-check' => Http::response(['success' => true, 'result' => ['domains' => ['estudio.example' => ['transferable' => true]]]]),
        ]);
        $data = ['zone' => $zone->id, 'auth_code' => 'example'];
        $this->actingAs(User::factory()->create())->post('/dashboard/transfer-check', $data)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($user)->get('/dashboard/account/migration?domain=estudio.example')->assertOk()->assertSee('ns1.example.');
        $this->get('/dashboard/account/migration?domain=invalid')->assertOk()->assertSee('Escribí un dominio');
        $this->post('/dashboard/transfer-check', $data)->assertSessionHas('transfer_status', fn (string $message): bool => str_contains($message, 'es elegible'));
        Http::assertSentCount(5);
    }
}
