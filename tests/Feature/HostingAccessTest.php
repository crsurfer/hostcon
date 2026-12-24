<?php

namespace Tests\Feature;

use App\Models\HostedSite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HostingAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_is_bound_to_the_right_account_and_rechecks_ownership(): void
    {
        config(['hostcon.bridge_secret' => str_repeat('b', 64)]);
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $site = HostedSite::create(['id' => (string) Str::ulid(), 'owner_id' => 72, 'email' => $owner->email, 'hostname' => 'site.example', 'name' => 'Proof', 'status' => 'active', 'stripe_subscription_id' => 'sub_files']);
        $ticket = bin2hex(random_bytes(32));
        DB::table('hosting_handoffs')->insert(['site_id' => $site->id, 'token_hash' => hash('sha256', $ticket), 'expires_at' => now()->addMinutes(5)]);
        $other = User::factory()->create();
        $this->actingAs($other)->get('/acceso/'.$ticket)->assertForbidden();
        $this->assertNull($site->fresh()->user_id);
        $this->actingAs($owner)->get('/acceso/'.$ticket)->assertRedirect(route('hosting.show'));
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => $owner->email, 'password' => 'password'])->assertRedirect();
        $item = (string) Str::ulid();
        Http::fake([config('hostcon.mysite_url').'/api/hostcon/inventory' => Http::sequence()->push([
            'site_id' => $site->id, 'owner_id' => 72, 'files' => [['id' => $item, 'name' => 'portada.jpg', 'size' => 1024]], 'more' => false, 'used' => 1024, 'quota' => 1073741824,
        ])->push([], 404)]);
        $this->get(route('hosting.files'))->assertOk()->assertSee('portada.jpg')->assertSee('/assets/'.$item.'/download', false);
        $this->get(route('hosting.files'))->assertNotFound();
        $this->actingAs($other)->withSession(['hosting.site_id' => $site->id])->get(route('hosting.files'))->assertNotFound();
        Http::assertSentCount(2);
    }
}
