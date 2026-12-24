<?php

namespace Tests\Feature;

use App\Models\HostedSite;
use App\Models\StorefrontOrder;
use App\Models\User;
use App\Services\DomainRegistration;
use App\Services\StorefrontCheckout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;
use Tests\TestCase;

final class StorefrontFulfillmentTest extends TestCase
{
    use RefreshDatabase;

    private function pay(): StorefrontOrder
    {
        config(['hostcon.registrar_account_id' => str_repeat('f', 32), 'hostcon.registrar_sandbox_token' => 'sandbox',
            'hostcon.storefront_qa' => true, 'hostcon.stripe_secret' => 'sk_test_shop',
            'hostcon.stripe_webhook_secret' => 'whsec_shop', 'hostcon.simulate' => false]);
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $this->actingAs($user);
        $order = StorefrontOrder::create(['domain' => 'sample-shop.com', 'user_id' => $user->id,
            'domain_cents' => 1200, 'renewal_cents' => 1400, 'interval' => 'monthly',
            'hosting_cents' => 999, 'hosting_renewal_cents' => 999, 'total_cents' => 2199,
            'stripe_session_id' => 'cs_test_abc', 'checkout_expires_at' => now()->addHour()]);
        $event = ['id' => 'cs_test_abc', 'metadata' => ['storefront_order' => $order->id], 'payment_status' => 'paid',
            'livemode' => false, 'mode' => 'subscription', 'currency' => 'usd', 'amount_total' => 2199, 'subscription' => 'sub_123'];
        app(StorefrontCheckout::class)->accept('checkout.session.completed', $event);
        app(StorefrontCheckout::class)->accept('checkout.session.completed', $event);

        return $order->refresh();
    }

    public function test_large_account_keeps_billing_and_domains_bounded_and_private(): void
    {
        $order = $this->pay();
        $other = User::factory()->create();
        $template = $order->getRawOriginal();
        foreach (array_chunk(range(1, 1000), 25) as $batch) {
            $rows = [];
            foreach ($batch as $n) {
                $rows[] = array_replace($template, [
                    'id' => (string) Str::ulid(),
                    'user_id' => $n === 1000 ? $other->id : $order->user_id,
                    'domain_owner_id' => null,
                    'domain' => "site-$n.example",
                    'stripe_session_id' => "cs_test_$n",
                    'stripe_subscription_id' => "sub_site_$n",
                ]);
            }
            StorefrontOrder::insert($rows);
        }
        foreach (['orders' => route('dashboard.account', 'billing'), 'domains' => route('dashboard.domains')] as $key => $url) {
            $this->get($url)->assertOk()->assertViewHas($key, fn ($page): bool => $page->total() === 1000 && $page->count() === 25 && $page->every(fn ($item): bool => $item->user_id === $order->user_id));
        }
    }

    public function test_only_the_owner_can_link_a_paid_plan_once(): void
    {
        config(['hostcon.bridge_secret' => str_repeat('b', 64)]);
        $order = $this->pay();
        $order->update(['subscription_status' => 'active']);
        $owner = User::findOrFail($order->user_id);
        $site = HostedSite::create(['id' => (string) Str::ulid(), 'owner_id' => 72, 'user_id' => $owner->id, 'email' => $owner->email, 'hostname' => 'site.example', 'name' => 'Proof', 'status' => 'inactive']);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/inventory' => Http::response(['site_id' => $site->id, 'owner_id' => 72])]);
        $this->withSession(['hosting.site_id' => $site->id]);
        $form = ['site_id' => $site->id, 'order' => $order->id];
        $order->update(['user_id' => User::factory()->create()->id]);
        $this->post(route('hosting.link'), $form)->assertNotFound();
        $order->update(['user_id' => $owner->id]);
        $this->post(route('hosting.link'), $form)->assertRedirect(route('hosting.show'));
        $this->assertSame($site->id, $order->refresh()->hosted_site_id);
        $this->assertSame('active', $site->refresh()->status);
        $this->assertFalse($site->allowsManagedDns());
        $this->post(route('hosting.link'), $form)->assertConflict();
    }

    public function test_retry_after_quote_failure_never_reposts_uncertain_registration_and_uses_remote_expiry(): void
    {
        $order = $this->pay();
        Http::assertNothingSent();
        $this->assertNull($order->domain_expires_at);
        $this->assertNotNull($order->registration_due_at);
        $this->get(route('storefront.order', $order))->assertSee('Registro pendiente de confirmación')->assertSee('Vinculación del sitio pendiente');
        $this->assertDatabaseCount('hosted_sites', 0);
        Http::fake([
            '*/domain-check' => Http::sequence()->pushStatus(503)->push(['success' => true, 'result' => ['domains' => [[
                'name' => $order->domain, 'tier' => 'standard', 'registrable' => true,
                'pricing' => ['currency' => 'USD', 'registration_cost' => '12.00', 'renewal_cost' => '14.00'],
            ]]]]),
            '*/registrations' => Http::response([], 503),
            '*/registration-status' => Http::response(['success' => true, 'result' => [
                'state' => 'succeeded', 'context' => ['domain_name' => $order->domain, 'registration' => [
                    'domain_name' => $order->domain, 'status' => 'active', 'auto_renew' => false, 'expires_at' => '2030-04-25T00:00:00Z',
                ]],
            ]]),
        ]);
        $worker = app(DomainRegistration::class);
        $worker->reconcileDue();
        $worker->reconcileDue();
        Http::assertSentCount(1);
        $this->travel(2)->days();
        $worker->reconcileDue();
        $this->assertSame('submitting', $order->refresh()->domain_settings['state']);
        $this->travel(2)->days();
        $worker->reconcileDue();
        $worker->reconcileDue();
        Http::assertSentCount(4);
        $this->assertSame('2030-04-25', $order->refresh()->domain_expires_at->toDateString());
        $this->assertNull($order->registration_due_at);
        $this->get(route('storefront.order', $order))->assertSee('25/04/2030');
    }

    public function test_subscription_events_update_only_the_matching_hosted_site_and_never_reverse_payment(): void
    {
        $order = $this->pay();
        $site = HostedSite::create(['id' => (string) Str::ulid(), 'owner_id' => 99, 'name' => 'Store', 'email' => 'store@example.com',
            'hostname' => 'sample-shop.com', 'status' => 'active', 'stripe_subscription_id' => 'sub_123']);
        $order->update(['hosted_site_id' => $site->id]);
        $transport = $this->createMock(ClientInterface::class);
        $responses = [];
        foreach (['past_due', 'past_due', 'active', 'canceled', 'canceled'] as $status) {
            $responses[] = [json_encode(['id' => 'sub_123', 'object' => 'subscription', 'status' => $status, 'livemode' => false,
                'metadata' => ['storefront_order' => $order->id]], JSON_THROW_ON_ERROR), 200, []];
        }
        $transport->expects($this->exactly(5))->method('request')->with('get', 'https://api.stripe.com/v1/subscriptions/sub_123')->willReturnOnConsecutiveCalls(...$responses);
        $original = ApiRequestor::httpClient();
        ApiRequestor::setHttpClient($transport);
        try {
            $this->event('invoice.payment_failed', ['id' => 'in_123', 'object' => 'invoice', 'parent' => ['subscription_details' => ['subscription' => 'sub_123']]]);
            $this->assertSame('inactive', $site->refresh()->status);
            $this->assertFalse($order->refresh()->hasActiveSubscription());
            $this->assertSame('paid', $order->status);
            $subscription = ['id' => 'sub_123', 'object' => 'subscription', 'metadata' => ['storefront_order' => $order->id]];
            $this->event('customer.subscription.updated', $subscription);
            $this->assertSame(1, $site->refresh()->revision);
            $this->event('invoice.paid', ['id' => 'in_124', 'object' => 'invoice', 'subscription' => 'sub_123']);
            $this->assertSame('active', $site->refresh()->status);
            $this->assertTrue($order->refresh()->hasActiveSubscription());
            $this->event('customer.subscription.deleted', $subscription);
            $this->assertSame('canceled', $site->refresh()->status);
            $this->assertSame(3, $site->revision);
            $site->update(['status' => 'active', 'stripe_subscription_id' => 'sub_other']);
            $this->event('customer.subscription.updated', $subscription);
            $this->assertSame('active', $site->refresh()->status);
            $this->assertSame(3, $site->revision);
            $this->get(route('storefront.order', $order))->assertSee('Suscripción cancelada');
        } finally {
            ApiRequestor::setHttpClient($original);
        }
    }

    public function test_historical_subscriptions_require_a_matching_sandbox_session_and_never_purchase_domains(): void
    {
        $order = $this->pay();
        $order->update(['subscription_status' => null, 'subscription_check_at' => now(), 'registration_due_at' => null]);
        $session = ['object' => 'checkout.session', 'id' => $order->stripe_session_id, 'livemode' => false, 'subscription' => 'sub_123', 'metadata' => ['storefront_order' => $order->id],
            'payment_status' => 'paid', 'customer' => 'cus_verified', 'mode' => 'subscription', 'currency' => 'usd', 'amount_total' => 2199];
        $sub = ['object' => 'subscription', 'id' => 'sub_123', 'livemode' => false, 'customer' => 'cus_verified', 'status' => 'active', 'metadata' => ['storefront_order' => $order->id]];
        $transport = $this->createMock(ClientInterface::class);
        $transport->expects($this->exactly(5))->method('request')->willReturnCallback(function (string $method, string $url) use ($session, $sub): array {
            static $i = 0;
            $i++;
            $this->assertSame('get', $method);
            $this->assertStringStartsWith('https://api.stripe.com/v1/', $url);
            $result = match ($i) {
                1 => ['livemode' => true] + $session,
                2,4 => $session,
                3 => ['customer' => 'cus_wrong'] + $sub,
                5 => $sub,
            };

            return [json_encode($result, JSON_THROW_ON_ERROR), 200, []];
        });
        $original = ApiRequestor::httpClient();
        ApiRequestor::setHttpClient($transport);
        try {
            $checkout = app(StorefrontCheckout::class);
            foreach ([false, false, true] as $expected) {
                $checkout->reconcileDueSubscriptions();
                $this->assertSame($expected, $order->refresh()->hasActiveSubscription());
                $this->travel(2)->days();
            }
            app(DomainRegistration::class)->reconcileDue();
            Http::assertNothingSent();
        } finally {
            ApiRequestor::setHttpClient($original);
        }
    }

    public function test_migration_only_schedules_lookups_for_existing_registrations(): void
    {
        $paid = $this->pay();
        $paid->update(['domain_expires_at' => now()->addYear()]);
        $submitted = $paid->replicate()->fill(['domain' => 'prior-sandbox.com', 'stripe_session_id' => 'cs_test_prior',
            'stripe_subscription_id' => 'sub_prior', 'registrar_domain' => 'prior-sandbox.com', 'domain_settings' => ['state' => 'submitting']]);
        $submitted->save();
        $migration = require database_path('migrations/2026_12_24_070819_add_fulfillment_to_storefront_orders.php');
        $migration->down();
        $migration->up();
        $this->assertNull($paid->refresh()->registration_due_at);
        $this->assertNull($paid->domain_expires_at);
        $this->assertNotNull($paid->subscription_check_at);
        $this->assertNotNull($submitted->refresh()->registration_due_at);
        Http::fake(['*/registration-status' => Http::response([], 404)]);
        app(DomainRegistration::class)->reconcileDue();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'GET' && str_ends_with($request->url(), '/prior-sandbox.com/registration-status'));
    }

    private function event(string $type, array $object): void
    {
        $body = json_encode(['id' => 'evt_test', 'type' => $type, 'livemode' => false, 'object' => 'event', 'data' => ['object' => $object + ['livemode' => false]]], JSON_THROW_ON_ERROR);
        $time = time();
        $signature = hash_hmac('sha256', $time.'.'.$body, 'whsec_shop');
        $this->call('POST', '/api/stripe/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => "t={$time},v1={$signature}"], $body)->assertNoContent();
    }
}
