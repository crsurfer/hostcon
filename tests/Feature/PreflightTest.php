<?php

namespace Tests\Feature;

use Tests\TestCase;

final class PreflightTest extends TestCase
{
    public function test_release_gate_rejects_a_local_runtime_and_mixed_environments(): void
    {
        $this->artisan('hostino:preflight --target=staging')->assertFailed();
        config(['app.env' => 'staging', 'app.url' => 'https://staging.example.org', 'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)), 'session.secure' => true, 'session.domain' => null,
            'session.driver' => 'database', 'cache.default' => 'database', 'hostcon.mysite_url' => 'https://editor.example.org',
            'hostcon.bridge_secret' => str_repeat('s', 64), 'hostcon.simulate' => false, 'hostcon.storefront_qa' => true,
            'hostcon.stripe_secret' => 'sk_test_example', 'hostcon.stripe_webhook_secret' => 'whsec_example', 'hostcon.stripe_annual_coupon' => 'coupon',
            'hostcon.registrar_account_id' => str_repeat('a', 32), 'hostcon.registrar_sandbox_token' => 'sandbox', 'hostcon.registrar_live_token' => null]);
        $this->artisan('hostino:preflight --target=staging')->assertSuccessful();
        config(['hostcon.stripe_secret' => 'sk_live_other']);
        $this->artisan('hostino:preflight --target=staging')->assertFailed();
        $this->artisan('hostino:preflight --target=production')->assertFailed();
    }
}
