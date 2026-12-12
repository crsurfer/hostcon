<?php

namespace Tests\Feature;

use App\Models\HostedSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

final class HostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_ticket_opens_separate_checkout_and_reports_state(): void
    {
        config(['hostcon.simulate' => true]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $siteId = (string) Str::ulid();

        $this->get('/')->assertOk()->assertSee('HOSTCON');
        $this->get('/activacion')->assertNotFound();
        $this->postJson('/api/mysite/handoffs', [])->assertForbidden();
        $ticket = $this->issueTicket($siteId);
        $this->get('/acceso/'.$ticket)->assertRedirect('/activacion');
        $this->get('/acceso/'.$ticket)->assertNotFound();
        $this->get('/activacion')->assertOk()->assertSee('Estudio Aurora');

        $this->post('/activacion', ['site_id' => $siteId, 'interval' => 'yearly'])->assertRedirect('/activacion');
        $this->assertDatabaseHas('hosted_sites', ['id' => $siteId, 'status' => 'active', 'interval' => 'yearly']);
        Http::assertSent(fn ($request): bool => $request['site_id'] === $siteId && $request['status'] === 'active' && $request['revision'] === 1);

        $this->post('/gestionar', ['site_id' => $siteId])->assertRedirect('/activacion');
        $this->assertSame('canceled', HostedSite::query()->findOrFail($siteId)->status);
        Http::assertSent(fn ($request): bool => $request['status'] === 'canceled' && $request['revision'] === 2);
    }

    public function test_stale_forms_cannot_manage_or_pay_for_a_different_site(): void
    {
        config(['hostcon.simulate' => true]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $first = (string) Str::ulid();
        $second = (string) Str::ulid();

        $this->get('/acceso/'.$this->issueTicket($first))->assertRedirect('/activacion');
        $this->get('/acceso/'.$this->issueTicket($second))->assertRedirect('/activacion');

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
        Http::assertSent(fn ($request): bool => $request['site_id'] === $siteId && $request['status'] === 'active');
    }

    private function issueTicket(string $siteId): string
    {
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
