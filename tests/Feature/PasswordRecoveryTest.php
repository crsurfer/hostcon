<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\RecoverPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class PasswordRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private function configureDelivery(): void
    {
        config([
            'app.url' => 'https://hostino.co',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp.example.org',
            'mail.from.address' => 'accounts@hostino.co',
        ]);
        Notification::fake();
        $this->withoutDefer();
    }

    public function test_recovery_is_hidden_without_a_delivery_transport(): void
    {
        Notification::fake();
        foreach (['log', 'array', 'failover', 'smtp'] as $mailer) {
            config(['mail.default' => $mailer, 'mail.from.address' => 'hello@example.com']);
            $this->get('/login')->assertDontSee('/forgot-password');
            $this->get('/forgot-password')->assertNotFound();
            $this->post('/forgot-password', ['email' => 'ana@example.com'])->assertNotFound();
        }
        Notification::assertNothingSent();
    }

    public function test_broker_does_not_disclose_accounts_or_accept_replayed_tokens(): void
    {
        $this->configureDelivery();
        $user = User::factory()->create(['email' => 'ana@example.com', 'google_id' => '987']);
        $this->get('/login')->assertSee('/forgot-password');
        $this->get('/forgot-password')->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        foreach (['unknown@example.com', 'Ana@example.com', $user->email] as $email) {
            $this->post('/forgot-password', compact('email'))->assertRedirect(route('password.request'))
                ->assertSessionHas('recovery_requested', true)->assertSessionHasNoErrors();
        }
        Notification::assertSentToTimes($user, RecoverPassword::class, 1);
        $notification = Notification::sent($user, RecoverPassword::class)->first();
        $mail = $notification->toMail($user);
        $this->assertStringStartsWith('https://hostino.co/reset-password/', $mail->actionUrl);
        $this->assertStringNotContainsString($user->email, $mail->actionUrl);
        $this->get('/reset-password/'.$notification->token)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
        $data = ['email' => $user->email, 'token' => $notification->token, 'password' => 'new-pass', 'password_confirmation' => 'new-pass'];
        $this->post('/reset-password', $data)->assertRedirect(route('login'))->assertSessionHas('password_reset');
        $this->assertTrue(Hash::check('new-pass', $user->refresh()->password));
        $this->assertSame('987', $user->google_id);
        $this->assertGuest();
        $this->post('/reset-password', $data)->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_expired_token_cannot_change_password(): void
    {
        $this->configureDelivery();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);
        $token = Notification::sent($user, RecoverPassword::class)->first()->token;
        $this->travel(61)->minutes();
        $this->post('/reset-password', ['email' => $user->email, 'token' => $token, 'password' => 'new-pass', 'password_confirmation' => 'new-pass'])
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->assertSame($user->password, $user->fresh()->password);
    }

    public function test_connected_sandbox_is_disclosed_before_choosing_a_plan(): void
    {
        config(['hostcon.registrar_sandbox_token' => 'fake', 'hostcon.registrar_account_id' => str_repeat('a', 32)]);
        Http::preventStrayRequests();
        Http::fake(['*/registrar-sandbox/domain-check' => Http::response(['success' => true, 'result' => ['domains' => [[
            'name' => 'demo.com', 'registrable' => true, 'tier' => 'standard',
            'pricing' => ['currency' => 'USD', 'registration_cost' => '10.46', 'renewal_cost' => '10.46'],
        ]]]])]);
        $this->withHeader('CF-IPCountry', 'US');
        $this->get('/dominios/buscar?q=demo.com')->assertOk()->assertSee('Test mode')->assertSee('aria-label="Choose domain demo.com"', false);
        $this->withSession(['storefront.cart' => ['name' => 'demo.com']])->get('/carrito/hosting')->assertOk()->assertSee('Test mode');
    }
}
