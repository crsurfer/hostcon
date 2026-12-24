<?php

namespace Tests\Feature;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Models\StorefrontOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

final class HostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_accepts_eight_characters_but_rejects_seven(): void
    {
        $this->get(route('register'))->assertOk()->assertSee('minlength="8"', false)->assertDontSee('minlength="12"', false);
        $account = ['name' => 'Ana', 'email' => 'ana@example.com', 'terms' => 'on'];
        $this->post(route('register.submit'), $account + [
            'password' => 'test123', 'password_confirmation' => 'test123',
        ])->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->post(route('register.submit'), $account + [
            'password' => 'test1234', 'password_confirmation' => 'test1234',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_catalog_links_to_hosting_domains_and_help(): void
    {
        $this->get('/')->assertOk()
            ->assertSee(route('login'))->assertDontSee(route('dashboard'))
            ->assertSee(route('hosting.plans'))
            ->assertSee(route('domains'))
            ->assertSee(route('help'));
        foreach (['/', '/hosting', '/ayuda'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('US$9.99')->assertSee('US$74.99')->assertSee('US$84.99')
                ->assertSee('1 GB de almacenamiento Cloud9 por sitio')
                ->assertDontSee('US$8.99');
        }
        $this->get('/dominios')->assertOk()->assertSee('Dominio propio');
        $this->get('/ayuda')->assertOk()->assertSee('Facturación');
    }

    public function test_annual_plan_shows_monthly_equivalent_but_charges_the_full_year(): void
    {
        $this->withSession(['storefront.cart' => [
            'key' => (string) Str::ulid(), 'name' => 'test.com', 'initial' => 1299, 'renewal' => 1299,
        ]])->get(route('storefront.plan'))->assertOk()
            ->assertSeeInOrder(['Anual', 'Preferred', 'US$6.25', 'US$74.99', 'US$84.99', 'US$44.89', 'Mensual', 'US$9.99'])
            ->assertSee('1 GB de almacenamiento')->assertSee('Cloud9')->assertDontSee('Cloudflare R2');

        $this->post(route('storefront.choose-plan'), ['interval' => 'yearly'])->assertRedirect(route('storefront.review'));
        $this->get(route('storefront.review'))->assertOk()
            ->assertSeeInOrder(['Hosting anual', 'US$74.99', 'US$87.98', 'US$84.99']);
    }

    public function test_signed_ticket_opens_separate_checkout_and_reports_state(): void
    {
        config(['hostcon.simulate' => true]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $siteId = (string) Str::ulid();

        $this->get('/')->assertOk()->assertSee('hostino')->assertSee('US$9.99')->assertSee('US$74.99');
        $this->get('/epic')->assertOk()->assertSee('Alianza con EpicStudio')->assertSee(config('hostcon.mysite_url'));
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/activacion')->assertRedirect(route('login'));
        $this->postJson('/api/mysite/handoffs', [])->assertForbidden();
        $ticket = $this->issueTicket($siteId);
        $this->get('/acceso/'.$ticket)->assertRedirect(route('login'))->assertSessionMissing('hosting.site_id');
        $user = User::factory()->create(['email' => 'aurora@example.test']);
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/acceso/'.$ticket);
        $this->get('/acceso/'.$ticket)->assertRedirect('/dashboard/hosting');
        $this->get('/acceso/'.$ticket)->assertNotFound();
        $this->get('/dashboard')->assertOk()->assertSee('Estudio Aurora');
        $this->get('/dashboard/hosting')->assertOk()->assertSee('Estudio Aurora')
            ->assertSee('US$9.99')->assertSee('US$6.25')->assertSee('Preferred')->assertSee('Cloud9')->assertDontSee('Cloudflare R2');

        $this->post('/dashboard/hosting/checkout', ['site_id' => $siteId, 'interval' => 'yearly'])->assertRedirect('/dashboard/hosting');
        $this->assertDatabaseHas('hosted_sites', ['id' => $siteId, 'status' => 'active', 'interval' => 'yearly']);
        Http::assertSent(fn ($request): bool => $request['site_id'] === $siteId && ($request['status'] ?? null) === 'active' && $request['revision'] === 1);

        $this->post('/dashboard/billing/portal', ['site_id' => $siteId])->assertRedirect('/dashboard/hosting');
        $this->assertSame('canceled', HostedSite::query()->findOrFail($siteId)->status);
        Http::assertSent(fn ($request): bool => ($request['status'] ?? null) === 'canceled' && $request['revision'] === 2);
    }

    public function test_stale_forms_cannot_manage_or_pay_for_a_different_site(): void
    {
        config(['hostcon.simulate' => true]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $this->actingAs(User::factory()->create(['email' => 'aurora@example.test']));
        $first = (string) Str::ulid();
        $second = (string) Str::ulid();

        $this->get('/acceso/'.$this->issueTicket($first))->assertRedirect('/dashboard/hosting');
        $this->get('/acceso/'.$this->issueTicket($second))->assertRedirect('/dashboard/hosting');

        $this->post('/activacion', ['site_id' => $first, 'interval' => 'yearly'])->assertConflict();
        $this->post('/gestionar', ['site_id' => $first])->assertConflict();
        $this->assertDatabaseMissing('hosted_sites', ['status' => 'active']);
        Http::assertNothingSent();
    }

    public function test_stripe_confirms_an_existing_checkout_after_a_price_change(): void
    {
        config([
            'hostcon.stripe_secret' => 'sk_test_hostcon',
            'hostcon.stripe_webhook_secret' => 'whsec_hostcon',
            'hostcon.monthly' => 999,
        ]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $siteId = (string) Str::ulid();
        $this->issueTicket($siteId);
        $key = (string) Str::ulid();
        $site = HostedSite::query()->findOrFail($siteId);
        $site->update(['status' => 'pending', 'checkout_key' => $key, 'stripe_session_id' => 'cs_test_site']);
        $metadata = ['site_id' => $siteId, 'checkout_key' => $key];
        $transport = $this->createMock(ClientInterface::class);
        $transport->expects($this->once())->method('request')
            ->with('get', 'https://api.stripe.com/v1/subscriptions/sub_site')
            ->willReturn([json_encode([
                'id' => 'sub_site', 'object' => 'subscription', 'status' => 'active', 'metadata' => $metadata,
            ], JSON_THROW_ON_ERROR), 200, []]);
        $originalTransport = ApiRequestor::httpClient();
        ApiRequestor::setHttpClient($transport);
        try {
            $payload = json_encode([
                'id' => 'evt_site_payment', 'object' => 'event', 'type' => 'checkout.session.completed', 'livemode' => false,
                'data' => ['object' => [
                    'id' => 'cs_test_site', 'object' => 'checkout.session', 'mode' => 'subscription',
                    'payment_status' => 'paid', 'currency' => 'usd', 'amount_total' => 899,
                    'subscription' => 'sub_site', 'metadata' => $metadata,
                ]],
            ], JSON_THROW_ON_ERROR);
            $time = time();
            $signature = hash_hmac('sha256', $time.'.'.$payload, 'whsec_hostcon');
            $this->call('POST', '/api/stripe/webhook', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
            ], $payload)->assertNoContent();
        } finally {
            ApiRequestor::setHttpClient($originalTransport);
        }

        $this->assertSame('active', $site->refresh()->status);
        Http::assertSent(fn ($request): bool => $request['site_id'] === $siteId && ($request['status'] ?? null) === 'active');
    }

    public function test_dns_changes_are_scoped_to_the_paid_site_in_the_session(): void
    {
        $siteId = (string) Str::ulid();
        $ticket = $this->issueTicket($siteId);
        $site = HostedSite::query()->findOrFail($siteId);
        $zone = str_repeat('a', 32);
        $record = str_repeat('b', 32);
        $provider = 'https://api.cloudflare.com/client/v4/zones/'.$zone.'/dns_records';
        $endpoint = '/dashboard/domains/dns';
        $site->update(['managed_domain' => 'aurora.example', 'cloudflare_zone_id' => $zone, 'status' => 'active']);
        config(['hostcon.cloudflare_dns_token' => 'scoped-test-token']);
        Http::preventStrayRequests();
        Http::fake([
            $provider.'?*' => Http::response([
                'success' => true,
                'result' => [['id' => $record, 'type' => 'TXT', 'name' => 'aurora.example', 'content' => 'example-token', 'ttl' => 1]],
                'result_info' => ['total_pages' => 1],
            ]),
            $provider.'*' => Http::response(['success' => true, 'result' => ['id' => $record]]),
        ]);

        $this->actingAs(User::factory()->create(['email' => 'aurora@example.test']))->get($endpoint)->assertNotFound();
        $this->get('/acceso/'.$ticket)->assertRedirect('/dashboard/hosting');
        $this->get($endpoint)->assertForbidden();
        Http::assertNothingSent();

        $site->update(['stripe_subscription_id' => 'sub_dns_paid', 'stripe_session_id' => 'cs_test_sandbox']);
        $this->get($endpoint)->assertForbidden();
        $site->update(['stripe_session_id' => 'cs_live_dns']);
        $this->get($endpoint)->assertOk()->assertSee('example-token');
        $payload = ['site_id' => $siteId, 'type' => 'TXT', 'name' => '@', 'content' => 'verification', 'ttl' => 1, 'zone' => str_repeat('f', 32)];
        $this->post($endpoint, ['site_id' => (string) Str::ulid()] + $payload)->assertConflict();
        $this->post($endpoint, $payload)->assertRedirect($endpoint);
        $this->patch($endpoint.'/'.$record, ['name' => '_dmarc'] + $payload)->assertRedirect($endpoint);
        $this->delete($endpoint.'/'.$record, ['site_id' => $siteId, 'confirm_delete' => 'on'])->assertRedirect($endpoint);
        $this->assertCount(4, Http::recorded(fn ($request): bool => str_starts_with($request->url(), $provider)));
        Http::assertSent(fn ($request): bool => $request->method() === 'POST' && $request->url() === $provider
            && $request['name'] === 'aurora.example' && $request->hasHeader('Authorization', 'Bearer scoped-test-token'));
        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH' && $request->url() === $provider.'/'.$record
            && $request['name'] === '_dmarc.aurora.example');
    }

    public function test_legal_pages_are_linked_and_requests_are_stored_encrypted(): void
    {
        foreach (['privacy', 'security', 'terms', 'trademark', 'privacy.choices'] as $routeName) {
            $this->get('/')->assertOk()->assertSee(route($routeName));
            $this->get(route($routeName))->assertOk()->assertSee('aria-current="page"', false);
        }

        $this->get('/security')->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/security', ['email' => 'invalid', 'message' => 'abc'])
            ->assertRedirect(route('security').'#contacto')->assertSessionHasErrors(['email', 'message']);
        $this->assertDatabaseCount('trust_requests', 0);

        $details = ['email' => 'reporter@example.com', 'message' => 'Encontré un problema de prueba.'];
        foreach (['security', 'privacy'] as $category) {
            $this->post(route($category.'.submit'), $details)
                ->assertRedirect(route($category).'#contacto')->assertSessionHas('trust_reference');
            $record = DB::table('trust_requests')->where('category', $category)->sole();
            $this->assertNotSame($details['email'], $record->email);
            $this->assertNotSame($details['message'], $record->message);
            $this->assertSame($details['email'], Crypt::decryptString($record->email));
            $this->assertSame($details['message'], Crypt::decryptString($record->message));
        }

        $this->artisan('hostino:trust-requests', ['reference' => $record->id, '--reviewed' => true])->assertSuccessful();
        $this->assertNotNull(DB::table('trust_requests')->where('id', $record->id)->value('reviewed_at'));
    }

    public function test_hostino_storefront_keeps_the_cart_through_registration_and_reconciles_stripe(): void
    {
        config([
            'hostcon.simulate' => false, 'hostcon.storefront_qa' => true,
            'hostcon.stripe_secret' => 'sk_test_hostino', 'hostcon.stripe_webhook_secret' => 'whsec_hostino',
        ]);
        $domain = 'cafedeprueba.com';
        $this->get(route('storefront.search', ['q' => 'cafedeprueba']))
            ->assertOk()->assertSee($domain)->assertSee('cafedeprueba.net')->assertSee('Catálogo de prueba');
        $this->post(route('storefront.select'), ['domain' => $domain])->assertRedirect(route('storefront.plan'));
        $this->post(route('storefront.choose-plan'), ['interval' => 'monthly'])->assertRedirect(route('storefront.review'));
        $this->get(route('storefront.review'))->assertOk()->assertSee('US$22.98')
            ->assertSee(route('storefront.account'))->assertSee(route('terms'))
            ->assertSee(route('privacy'))->assertSee(route('privacy.choices'))
            ->assertDontSee('name="terms" required checked', false);
        foreach (['register', 'login'] as $account) {
            $this->post(route('storefront.account'), ['account' => $account])->assertSessionHasErrors('terms');
            $this->post(route('storefront.account'), ['account' => $account, 'terms' => 'on'])->assertRedirect(route($account));
        }
        $this->get(route('register'))->assertSee('name="terms" required checked', false);
        $this->post(route('storefront.checkout'), ['confirmed' => 'on'])->assertRedirect(route('login'));
        $credentials = ['email' => 'qa-native@example.com', 'password' => 'sandbox-checkout-test'];
        $this->post(route('register.submit'), $credentials + [
            'name' => 'Hostino QA', 'password_confirmation' => $credentials['password'], 'terms' => 'on',
        ])->assertRedirect(route('storefront.review'));

        $this->get(route('storefront.review'))->assertSee('name="terms" required checked', false);
        $this->post(route('storefront.checkout'), ['confirmed' => 'on'])->assertSessionHasErrors('terms');
        $this->get(route('storefront.review'))->assertDontSee('name="terms" required checked', false);
        $this->post(route('storefront.checkout'), ['terms' => 'on'])->assertSessionHasErrors('confirmed');
        $this->assertDatabaseCount('storefront_orders', 0);

        $transport = $this->createMock(ClientInterface::class);
        $transport->expects($this->exactly(2))->method('request')->willReturnCallback(
            function (string $method, string $url, array $headers, array $params) use ($domain): array {
                if ($method === 'post') {
                    $this->assertSame('https://api.stripe.com/v1/checkout/sessions', $url);
                    $this->assertSame('subscription', $params['mode']);
                    $this->assertSame(1299, $params['line_items'][0]['price_data']['unit_amount']);
                    $this->assertStringContainsString($domain, $params['line_items'][0]['price_data']['product_data']['name']);
                    $this->assertArrayNotHasKey('recurring', $params['line_items'][0]['price_data']);
                    $this->assertSame(999, $params['line_items'][1]['price_data']['unit_amount']);
                    $this->assertSame('month', $params['line_items'][1]['price_data']['recurring']['interval']);
                } else {
                    $this->assertSame('https://api.stripe.com/v1/checkout/sessions/cs_test_storefront', $url);
                }

                return [json_encode([
                    'id' => 'cs_test_storefront', 'object' => 'checkout.session', 'livemode' => false,
                    'status' => 'open', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_storefront',
                ], JSON_THROW_ON_ERROR), 200, []];
            },
        );
        $originalTransport = ApiRequestor::httpClient();
        ApiRequestor::setHttpClient($transport);
        try {
            for ($attempt = 0; $attempt < 2; $attempt++) {
                $this->post(route('storefront.checkout'), ['confirmed' => 'on', 'terms' => 'on'])
                    ->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_storefront');
            }
        } finally {
            ApiRequestor::setHttpClient($originalTransport);
        }

        $order = StorefrontOrder::query()->sole();
        $time = time();
        $payload = json_encode([
            'id' => 'evt_storefront', 'type' => 'checkout.session.completed', 'livemode' => false,
            'data' => ['object' => [
                'id' => 'cs_test_storefront', 'object' => 'checkout.session', 'livemode' => false,
                'mode' => 'subscription', 'payment_status' => 'paid', 'amount_total' => 2298, 'currency' => 'usd',
                'subscription' => 'sub_test_storefront', 'metadata' => ['storefront_order' => $order->getKey()],
            ]],
        ], JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $time.'.'.$payload, 'whsec_hostino');
        $this->call('POST', '/api/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}",
        ], $payload)->assertNoContent();
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->get(route('storefront.order', $order))->assertOk()
            ->assertSee('Registro pendiente de confirmación')->assertDontSee('Vencimiento de prueba');
        $this->assertNull($order->domain_expires_at);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->get(route('storefront.order', $order))->assertRedirect(route('login'));
        $this->post(route('login.submit'), $credentials)->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertSee($domain)->assertDontSee('Continuar con EpicStudio');
    }

    public function test_native_dns_console_reads_and_writes_only_the_assigned_zone(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $zone = ManagedDnsZone::query()->create([
            'user_id' => $owner->getKey(), 'managed_domain' => 'qa.example',
            'cloudflare_zone_id' => str_repeat('a', 32),
        ]);
        $params = ['zone' => $zone->getKey()];
        $endpoint = 'https://api.cloudflare.com/client/v4/zones/'.$zone->cloudflare_zone_id;
        config(['hostcon.cloudflare_dns_token' => 'scoped-zone-token']);
        Http::preventStrayRequests();
        Http::fake([
            $endpoint => Http::response(['success' => true, 'result' => ['status' => 'active', 'name_servers' => ['paul.ns.cloudflare.com']]]),
            $endpoint.'/dns_settings' => Http::response(['success' => true, 'result' => ['multi_provider' => false]]),
            $endpoint.'/dnssec' => Http::response(['success' => true, 'result' => ['status' => 'active', 'ds' => '12345 13 2 ABCD']]),
            $endpoint.'/dns_records?*' => Http::response(['success' => true, 'result' => []]),
            $endpoint.'/dns_records' => Http::response(['success' => true, 'result' => ['id' => str_repeat('c', 32)]]),
            $endpoint.'/dns_records/export' => Http::response('$ORIGIN qa.example.'.PHP_EOL, 200, ['Content-Type' => 'text/plain']),
            $endpoint.'/dns_records/import' => Http::response(['success' => true, 'result' => ['recs_added' => 1, 'total_records_parsed' => 1]]),
        ]);

        $this->get(route('dashboard.dns.index', $params))->assertRedirect(route('login'));
        $this->actingAs($other)->get(route('dashboard.dns.settings', $params))->assertNotFound();
        Http::assertNothingSent();

        $this->actingAs($owner)->get(route('dashboard.domains'))->assertOk()->assertSee(route('dashboard.dns.index', $params));
        $this->get(route('dashboard.dns.index', $params + ['search' => 'www', 'type' => 'A', 'proxied' => '1']))
            ->assertOk()->assertSee('Agregar registro');
        $this->get(route('dashboard.dns.settings', $params))->assertOk()->assertSee('paul.ns.cloudflare.com')->assertSee('12345 13 2 ABCD');
        $this->get(route('dashboard.dns.export', $params))->assertOk()->assertSee('qa.example.');
        $this->post(route('dashboard.dns.settings.update', $params), [
            'site_id' => $zone->getKey(), 'setting' => 'multi_provider', 'value' => '1', 'confirmed' => 'on',
        ])->assertRedirect(route('dashboard.dns.settings', $params));
        $this->post(route('dashboard.dns.store', $params), [
            'site_id' => $zone->getKey(), 'type' => 'A', 'name' => 'www', 'content' => '192.0.2.3', 'ttl' => 600,
            'proxied' => '1', 'comment' => 'Web', 'tags' => 'team:hostino, env:qa',
        ])->assertRedirect(route('dashboard.dns.index', $params));
        $this->post(route('dashboard.dns.import', $params), [
            'site_id' => $zone->getKey(), 'zone_file' => UploadedFile::fake()->createWithContent('qa.zone', 'www IN A 192.0.2.3'),
            'confirmed' => 'on',
        ])->assertRedirect(route('dashboard.dns.index', $params))->assertSessionHas('dns_status');

        Http::assertSent(fn ($request): bool => str_starts_with($request->url(), $endpoint.'/dns_records?')
            && str_contains($request->url(), 'search=www') && str_contains($request->url(), 'proxied=true'));
        Http::assertSent(fn ($request): bool => $request->method() === 'PATCH' && $request->url() === $endpoint.'/dns_settings'
            && $request['multi_provider'] === true);
        Http::assertSent(fn ($request): bool => $request->method() === 'POST' && $request->url() === $endpoint.'/dns_records'
            && $request['proxied'] === true && $request['ttl'] === 1 && $request['tags'] === ['team:hostino', 'env:qa']);
    }

    public function test_admin_health_monitors_read_operations_and_guards_access(): void
    {
        $admin = User::factory()->create();
        config(['hostcon.admin_user_id' => $admin->getKey(), 'hostcon.cloudflare_dns_token' => null, 'hostcon.stripe_secret' => null,
            'hostcon.registrar_sandbox_token' => null]);
        Http::preventStrayRequests();
        $base = rtrim((string) config('app.url'), '/');
        Http::fake([$base.'/dashboard' => Http::response('', 302), $base.'/admin' => Http::response('', 302), $base.'/*' => Http::response('public read', 200)]);
        $this->get('/admin')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
        $this->actingAs($admin)->post('/admin/health')->assertRedirect(route('admin.health'));
        $this->get('/admin')->assertOk()->assertSee('Operativo')->assertSee('Sin conexión o zona habilitada')->assertSee('Respuesta esperada')
            ->assertSee('/dashboard/domains/dns/import')->assertSee('/api/stripe/webhook');
        Http::assertNotSent(fn ($request): bool => $request->method() !== 'GET');
    }

    private function issueTicket(string $siteId): string
    {
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/inventory' => fn ($request) => Http::response(['site_id' => $request['site_id'], 'owner_id' => 7])]);
        $secret = str_repeat('a', 64);
        config(['hostcon.bridge_secret' => $secret]);
        $body = json_encode([
            'site_id' => $siteId, 'owner_id' => 7, 'name' => 'Estudio Aurora',
            'email' => 'aurora@example.test', 'hostname' => 'aurora.localhost',
        ], JSON_THROW_ON_ERROR);
        $time = (string) now()->timestamp;
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HOSTCON_TIME' => $time,
            'HTTP_X_HOSTCON_SIGNATURE' => hash_hmac('sha256', $time.'.'.$body, $secret),
        ];

        return $this->call('POST', '/api/mysite/handoffs', [], [], [], $headers, $body)->assertCreated()->json('ticket');
    }
}
