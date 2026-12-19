<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_registration_requires_consent_and_preserves_the_cart(): void
    {
        $this->withSession(['storefront.cart' => ['key' => 'cart-key']]);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('google.confirm'));
        $this->assertGuest();
        $this->get(route('google.confirm'))->assertOk()->assertSee('ana@gmail.com')->assertDontSee('name="password"', false);
        $this->post(route('google.register'))->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('users', 0);
        $this->post(route('google.register'), ['terms' => 'on'])->assertRedirect(route('storefront.review'))
            ->assertSessionHas('storefront.cart.key', 'cart-key')->assertSessionMissing('google.pending');
        $this->assertAuthenticatedAs(User::where('google_id', '123456')->sole());
    }

    public function test_returning_google_user_is_identified_by_subject(): void
    {
        $user = User::factory()->create(['google_id' => '123456', 'email' => 'ana@gmail.com']);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_does_not_take_over_a_password_account(): void
    {
        User::factory()->create(['email' => 'ana@gmail.com']);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_invalid_state_cannot_be_replayed(): void
    {
        $this->startGoogle();
        $state = session('google.flow.state');
        foreach (['invalid', $state] as $value) {
            $this->get(route('google.callback', ['state' => $value, 'code' => 'example']))
                ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        }
        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_unverified_email_cannot_register(): void
    {
        $this->startGoogle(false);
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('login'))->assertSessionMissing('google.pending');
        $this->assertGuest();
    }

    private function startGoogle(bool $verified = true): void
    {
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'example']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => '123456', 'name' => 'Ana', 'email' => 'ana@gmail.com', 'email_verified' => $verified,
            ]),
        ]);
        foreach (['login', 'register'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Continuar con Google')->assertDontSee('Buscar dominios');
        }
        $response = $this->post(route('google.start'))->assertRedirect()->assertSessionHas('google.flow.state');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
    }
}
