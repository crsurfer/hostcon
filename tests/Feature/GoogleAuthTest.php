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

    public function test_verified_gmail_links_without_replacing_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com']);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('123456', $user->refresh()->google_id);
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_unverified_workspace_account_can_recover_and_link_once(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ana@example.com']);
        $this->startGoogle(email: 'Ana@example.com', hostedDomain: 'example.com');
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('google.confirm'));
        $this->assertGuest();
        $this->get(route('google.confirm'))->assertOk()->assertSee('¿Olvidaste tu contraseña?');
        $this->post(route('google.link'), ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertGuest();
        $this->post(route('google.link'), ['reset' => 1, 'password' => 'replacement', 'password_confirmation' => 'replacement'])
            ->assertRedirect(route('dashboard'))->assertSessionMissing('google.pending');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('123456', $user->refresh()->google_id);
        $this->assertNotNull($user->email_verified_at);
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'replacement'])->assertRedirect(route('dashboard'));
    }

    public function test_external_email_requires_the_existing_password(): void
    {
        $user = User::factory()->create(['email' => 'ana@example.com']);
        $this->startGoogle(email: $user->email);
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('google.confirm'));
        $this->get(route('google.confirm'))->assertDontSee('¿Olvidaste tu contraseña?');
        $this->post(route('google.link'), ['reset' => 1, 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasErrors('current_password');
        $this->assertGuest();
        $this->post(route('google.link'), ['current_password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('123456', $user->refresh()->google_id);
    }

    public function test_google_does_not_take_over_an_already_linked_account(): void
    {
        $user = User::factory()->create(['email' => 'ana@gmail.com', 'google_id' => 'other']);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertSame('other', $user->refresh()->google_id);
    }

    public function test_google_user_can_add_a_password_only_with_fresh_proof(): void
    {
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']));
        $this->post(route('google.register'), ['terms' => 'on']);
        $this->get(route('dashboard.account', 'profile'))->assertOk()->assertSee('Guardar contraseña')->assertDontSee('name="current_password"', false);
        $data = ['password' => 'new-password', 'password_confirmation' => 'new-password'];
        $this->post(route('account.password'), $data)->assertSessionHas('password_saved');
        $this->post(route('account.password'), $data)->assertSessionHasErrors('current_password');
        $this->post(route('logout'));
        $this->post(route('login.submit'), ['email' => 'ana@gmail.com', 'password' => 'new-password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs(User::where('google_id', '123456')->sole());
    }

    public function test_expired_google_proof_cannot_replace_a_password(): void
    {
        $user = User::factory()->create(['google_id' => '123456', 'email' => 'ana@gmail.com']);
        $this->startGoogle();
        $this->get(route('google.callback', ['state' => session('google.flow.state'), 'code' => 'example']));
        $this->travel(11)->minutes();
        $this->post(route('account.password'), ['password' => 'replacement', 'password_confirmation' => 'replacement'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($user->password, $user->fresh()->password);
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

    private function startGoogle(bool $verified = true, string $email = 'ana@gmail.com', ?string $hostedDomain = null): void
    {
        config(['services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response(['access_token' => 'example']),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => '123456', 'name' => 'Ana', 'email' => $email, 'hd' => $hostedDomain, 'email_verified' => $verified,
            ]),
        ]);
        foreach (['login', 'register'] as $page) {
            $this->get(route($page))->assertOk()->assertSee('Continuar con Google')->assertDontSee('Buscar dominios');
        }
        $response = $this->post(route('google.start'))->assertRedirect()->assertSessionHas('google.flow.state');
        $this->assertStringStartsWith('https://accounts.google.com/o/oauth2/v2/auth?', $response->headers->get('Location'));
    }
}
