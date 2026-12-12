<?php

namespace Tests\Feature;

use App\Models\HostedSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_signed_ticket_opens_separate_checkout_and_reports_state(): void
    {
        $secret = str_repeat('a', 64);
        config(['hostcon.bridge_secret' => $secret, 'hostcon.simulate' => true]);
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/status' => Http::response(null, 204)]);
        $siteId = (string) Str::ulid();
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

        $this->get('/')->assertOk()->assertSee('HOSTCON');
        $this->get('/activacion')->assertNotFound();
        $this->postJson('/api/mysite/handoffs', [])->assertForbidden();
        $ticket = $this->call('POST', '/api/mysite/handoffs', [], [], [], $headers, $body)->assertCreated()->json('ticket');
        $this->get('/acceso/'.$ticket)->assertRedirect('/activacion');
        $this->get('/acceso/'.$ticket)->assertNotFound();
        $this->get('/activacion')->assertOk()->assertSee('Estudio Aurora');

        $this->post('/activacion', ['interval' => 'yearly'])->assertRedirect('/activacion');
        $this->assertDatabaseHas('hosted_sites', ['id' => $siteId, 'status' => 'active', 'interval' => 'yearly']);
        Http::assertSent(fn ($request): bool => $request['site_id'] === $siteId && $request['status'] === 'active' && $request['revision'] === 1);

        $this->post('/gestionar')->assertRedirect('/activacion');
        $this->assertSame('canceled', HostedSite::query()->findOrFail($siteId)->status);
        Http::assertSent(fn ($request): bool => $request['status'] === 'canceled' && $request['revision'] === 2);
    }
}
