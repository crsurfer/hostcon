<?php

namespace Tests\Feature;

use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use App\Models\User;
use App\Services\CloudflareRegistrar;
use App\Services\DomainRegistration;
use App\Services\StorefrontCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DomainPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_dns_connection_is_limited_to_owned_zones_and_preserves_existing_records(): void
    {
        config(['hostcon.cloudflare_dns_token' => 'dns-test']);
        $owner = User::factory()->create();
        $zone = ManagedDnsZone::create(['user_id' => $owner->id, 'managed_domain' => 'demo-hostino.com', 'cloudflare_zone_id' => str_repeat('d', 32)]);
        $api = 'https://api.cloudflare.com/client/v4/zones/'.$zone->cloudflare_zone_id;
        Http::preventStrayRequests();
        Http::fake([
            $api => Http::response(['success' => true, 'result' => ['name' => $zone->managed_domain, 'status' => 'active']]),
            "$api/dns_records?*" => Http::sequence()
                ->push(['success' => true, 'result' => [['name' => $zone->managed_domain, 'type' => 'A', 'content' => '192.0.2.1']]])
                ->push(['success' => true, 'result' => [['name' => $zone->managed_domain, 'type' => 'MX', 'content' => 'mail.example.com']]])
                ->push(['success' => true, 'result' => [['name' => 'www.'.$zone->managed_domain, 'type' => 'CNAME', 'content' => 'sites.example.com']]])
                ->push(['success' => true, 'result' => []]),
            "$api/dns_records/batch" => Http::response(['success' => true, 'result' => []]),
        ]);
        $path = route('dashboard.dns.connect', ['zone' => $zone->id]);
        $data = ['site_id' => $zone->id, 'target' => 'sites.example.com', 'verification' => 'epic-verify='.str_repeat('b', 40), 'confirmed' => 'on'];
        $this->actingAs(User::factory()->create())->post($path, $data)->assertNotFound();
        Http::assertNothingSent();
        $this->actingAs($owner)->post($path, $data)->assertSessionHasErrors('dns');
        Http::assertSentCount(2);
        $this->post($path, $data)->assertSessionHas('dns_status');
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST' && $request->url() === "$api/dns_records/batch"
            && count($request['posts']) === 2 && $request['posts'][0]['type'] === 'CNAME' && $request['posts'][1]['type'] === 'TXT');
    }

    public function test_timeout_is_reconciled_without_resubmission(): void
    {
        $api = $this->configure();
        Http::fake([
            "$api/domain-check" => Http::response($this->price()),
            "$api/registrations" => Http::failedConnection(),
            "$api/registrations/demo-hostino.com/registration-status" => Http::response($this->registrationResult()),
        ]);
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $endpoint = route('dashboard.domain.update', [$order, 'domain']);
        $this->actingAs($owner)->post($endpoint, ['action' => 'register'])->assertRedirect();
        $this->assertSame('submitting', $order->refresh()->domain_settings['state']);
        $this->post($endpoint, ['action' => 'register'])->assertRedirect();
        $this->assertSame('registered', $order->refresh()->domain_settings['state']);
    }

    public function test_live_registration_requires_interactive_approval_and_uses_separate_credentials(): void
    {
        $api = str_replace('registrar-sandbox', 'registrar', $this->configure());
        Http::fake(["$api/domain-check" => Http::response($this->price())]);
        $this->artisan('hostino:registrar register demo-hostino.com --live --no-interaction')->assertFailed();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer separate-token'));
    }

    public function test_live_requests_never_use_the_sandbox_contact(): void
    {
        $api = str_replace('registrar-sandbox', 'registrar', $this->configure());
        Http::fake(["$api/registrations" => Http::response($this->registrationResult())]);
        app(CloudflareRegistrar::class)->register('demo-hostino.com', true);
        Http::assertSent(fn (Request $request): bool => $request->url() === "$api/registrations"
            && ! array_key_exists('contacts', $request->data()));
    }

    private function order(User $user, string $status = 'paid'): StorefrontOrder
    {
        return StorefrontOrder::create([
            'user_id' => $user->id, 'domain' => 'demo-hostino.com', 'domain_cents' => 1299, 'renewal_cents' => 1399,
            'interval' => 'yearly', 'hosting_cents' => 7499, 'hosting_renewal_cents' => 8499, 'total_cents' => 8798,
            'status' => $status, 'stripe_session_id' => 'cs_test_'.Str::random(15), 'checkout_expires_at' => now()->addHour(),
            'paid_at' => now(), 'domain_expires_at' => now()->addYear(),
        ]);
    }

    private function configure(): string
    {
        $account = str_repeat('b', 32);
        config(['hostcon.registrar_account_id' => $account, 'hostcon.registrar_sandbox_token' => 'sandbox-token',
            'hostcon.registrar_live_token' => 'separate-token', 'hostcon.simulate' => false, 'hostcon.storefront_qa' => true,
            'hostcon.stripe_secret' => 'sk_test_mock', 'hostcon.stripe_webhook_secret' => 'whsec_mock']);
        Http::preventStrayRequests();

        return "https://api.cloudflare.com/client/v4/accounts/$account/registrar-sandbox";
    }

    private function price(string $initial = '12.99'): array
    {
        return ['success' => true, 'result' => ['domains' => [[
            'name' => 'demo-hostino.com', 'registrable' => true, 'tier' => 'standard',
            'pricing' => ['currency' => 'USD', 'registration_cost' => $initial, 'renewal_cost' => '13.99'],
        ]]]];
    }

    private function registrationResult(bool $renew = false): array
    {
        return ['success' => true, 'result' => ['state' => 'succeeded', 'context' => [
            'domain_name' => 'demo-hostino.com', 'registration' => ['domain_name' => 'demo-hostino.com', 'status' => 'active',
                'auto_renew' => $renew, 'locked' => true, 'privacy_mode' => 'redaction', 'expires_at' => '2028-01-18T00:00:00Z'],
        ]]];
    }

    public function test_payment_submits_one_sandbox_registration_and_polls_before_enabling_renewal(): void
    {
        $api = $this->configure();
        $owner = User::factory()->create();
        $order = $this->order($owner, 'pending');
        Http::fake([
            "$api/domain-check" => Http::response($this->price()),
            "$api/registrations" => Http::response(['success' => true, 'result' => ['state' => 'in_progress', 'context' => ['domain_name' => $order->domain]]], 202),
            "$api/registrations/$order->domain/registration-status" => Http::response($this->registrationResult()),
            "$api/registrations/$order->domain" => Http::response($this->registrationResult(true)),
        ]);
        $session = ['id' => $order->stripe_session_id, 'livemode' => false, 'mode' => 'subscription', 'currency' => 'usd', 'amount_total' => 8798,
            'subscription' => 'sub_test', 'payment_status' => 'paid', 'metadata' => ['storefront_order' => $order->id]];
        $checkout = app(StorefrontCheckout::class);
        $checkout->accept('checkout.session.completed', $session);
        $checkout->accept('checkout.session.completed', $session);
        Http::assertNothingSent();
        app(DomainRegistration::class)->reconcileDue();
        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request->url() === "$api/registrations"
            && $request->hasHeader('Authorization', 'Bearer sandbox-token') && $request['domain_name'] === $order->domain
            && $request['contacts']['registrant']['email'] === 'hostino-qa@example.com'
            && $request['auto_renew'] === false && $request['years'] === 1);
        $this->assertSame('registering', $order->refresh()->domain_settings['state']);
        $this->actingAs($owner)->get(route('dashboard.domain', $order))->assertOk()->assertSee('Procesando');
        $endpoint = route('dashboard.domain.update', [$order, 'domain']);
        $this->post($endpoint, ['action' => 'sync'])->assertRedirect();
        $this->get(route('dashboard.domain', $order))->assertOk()->assertSee('Activo en pruebas')->assertSee('18/01/2028')->assertSee('Datos ocultos');
        $this->post($endpoint, ['action' => 'renew', 'renew' => '1'])->assertRedirect();
        Http::assertSent(fn (Request $request): bool => $request->method() === 'PATCH' && $request['auto_renew'] === true);
        $this->assertTrue($order->refresh()->domain_settings['registration']['auto_renew']);
    }

    public function test_no_payment_or_matching_domain_name_grants_real_dns(): void
    {
        Http::fake();
        config(['hostcon.registrar_sandbox_token' => null]);
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('dashboard.domain', $order))->assertNotFound();
        $this->post(route('dashboard.domain.update', [$order, 'domain']), ['action' => 'register'])->assertNotFound();
        $this->actingAs($owner)->get(route('dashboard.domain', $this->order($owner, 'pending')))->assertNotFound();
        $this->get(route('dashboard.domains'))->assertOk()->assertSee(route('dashboard.domain', $order));
        $this->get(route('storefront.order', $order))->assertSee('Administrar dominio');
        foreach (['domain', 'products', 'access', 'dns'] as $tab) {
            $this->get(route('dashboard.domain', [$order, $tab]))->assertOk()->assertSee($order->domain)->assertDontSee('Abrir editor DNS');
        }
        $this->post(route('dashboard.domain.update', [$order, 'domain']), ['action' => 'register'])->assertSessionHas('domain_status');
        Http::assertNothingSent();
    }

    public function test_price_change_stops_purchase_and_a_duplicate_cannot_claim_a_registration(): void
    {
        $api = $this->configure();
        Http::fake(["$api/domain-check" => Http::sequence()->push($this->price('18.99'))->push($this->price())->push($this->price()),
            "$api/registrations" => Http::response($this->registrationResult(), 201)]);
        $owner = User::factory()->create();
        $order = $this->order($owner);
        $url = route('dashboard.domain.update', [$order, 'domain']);
        $this->actingAs($owner)->post($url, ['action' => 'register'])->assertRedirect();
        $this->assertNull($order->refresh()->registrar_domain);
        Http::assertSentCount(1);
        $this->post($url, ['action' => 'register'])->assertRedirect();
        $other = User::factory()->create();
        $duplicate = $this->order($other);
        $this->actingAs($other)->post(route('dashboard.domain.update', [$duplicate, 'domain']), ['action' => 'register'])->assertRedirect();
        $this->assertNull($duplicate->refresh()->registrar_domain);
        Http::assertSentCount(4);
    }

    public function test_invitation_revocation_and_two_party_transfer_do_not_transfer_billing(): void
    {
        $owner = User::factory()->create();
        $guest = User::factory()->create();
        $order = $this->order($owner);
        $url = route('dashboard.domain.update', [$order, 'access']);
        $panel = route('dashboard.domain', $order);
        $this->actingAs($owner)->post($url, ['action' => 'invite', 'email' => $guest->email])->assertRedirect();
        $this->actingAs($guest)->get(route('dashboard.domains'))->assertSee($order->domain);
        $this->get($panel)->assertSee('Invitación de lectura');
        $this->post($url, ['action' => 'accept'])->assertRedirect();
        $this->post(route('dashboard.domain.update', [$order, 'domain']), ['action' => 'renew', 'renew' => 1])->assertForbidden();
        $this->actingAs($owner)->post($url, ['action' => 'revoke', 'user' => $guest->id])->assertRedirect();
        $this->actingAs($guest)->get($panel)->assertNotFound();
        $transfer = ['action' => 'transfer', 'email' => $guest->email, 'domain' => $order->domain];
        $this->actingAs($owner)->post($url, $transfer)->assertSessionHasErrors('confirmed');
        $this->post($url, $transfer + ['confirmed' => 'on'])->assertRedirect();
        $this->assertSame($owner->id, $order->refresh()->domainOwnerId());
        $this->actingAs($guest)->post($url, ['action' => 'accept'])->assertRedirect();
        $this->assertSame($guest->id, $order->refresh()->domainOwnerId());
        $this->get(route('storefront.order', $order))->assertNotFound();
        $this->actingAs($owner)->get($panel)->assertNotFound();
        $this->get(route('storefront.order', $order))->assertOk();
    }
}
