<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_country_precedes_browser_and_manual_choice_precedes_country(): void
    {
        $this->withHeaders(['CF-IPCountry' => 'GT', 'Accept-Language' => 'en-US'])->get('/')
            ->assertOk()->assertHeader('Content-Language', 'es')->assertSee('Todo empieza con');
        $this->withHeaders(['CF-IPCountry' => 'US', 'Accept-Language' => 'es'])->get('/')
            ->assertOk()->assertSee('It all starts with')->assertSee('Search domains')->assertSee('One payment of US$74.99')->assertSee('Privacy policy');
        $this->withHeader('CF-IPCountry', 'XX')->withHeader('Accept-Language', 'en-GB')->get('/login')
            ->assertOk()->assertSee('Sign in')->assertHeader('Content-Language', 'en');
        $this->withCookie('hostino_language', 'es')->withHeader('CF-IPCountry', 'US')->get('/')->assertSee('Todo empieza con');
    }

    public function test_choice_is_persisted_and_automatic_clears_the_cookie(): void
    {
        $this->post('/language', ['language' => 'en', 'path' => '/dominios/buscar?q=test.com'])
            ->assertCookie('hostino_language', 'en')->assertRedirect('/dominios/buscar?q=test.com');
        $this->post('/language', ['language' => 'auto', 'path' => '/'])->assertCookieExpired('hostino_language');
        $this->post('/language', ['language' => 'en', 'path' => '//other.example'])->assertBadRequest();
        $this->post('/language', ['language' => 'en', 'path' => '/\\other.example'])->assertBadRequest();
        $this->post('/language', ['language' => 'invalid', 'path' => '/'])->assertSessionHasErrors('language');
    }

    public function test_english_domain_results_and_registration_hint(): void
    {
        config(['hostcon.storefront_qa' => true, 'hostcon.registrar_sandbox_token' => null]);
        $this->withHeader('CF-IPCountry', 'US');
        $this->get('/register')->assertOk()->assertSee('Password (at least 8 characters)');
        $this->get(route('storefront.search', ['q' => 'estudio.com']))->assertOk()->assertSee('Domains for estudio.com');
    }

    public function test_english_pages_and_account_navigation(): void
    {
        $this->withHeader('CF-IPCountry', 'GB');
        foreach (['/hosting', '/dominios', '/ayuda', '/register', '/privacy', '/privacy/choices', '/security', '/terms', '/trademark', '/epic', '/dominios/buscar'] as $url) {
            $this->get($url)->assertOk()->assertSee('My account')->assertDontSee('Mi cuenta');
        }
        $this->actingAs(User::factory()->create());
        foreach (['/dashboard', '/dashboard/domains', '/dashboard/account/migration', '/dashboard/account/profile', '/dashboard/account/billing', '/dashboard/account/email', '/dashboard/account/dns'] as $url) {
            $this->get($url)->assertOk()->assertSee('DNS zones')->assertSee('Billing')->assertSee('Sign out');
        }
    }
}
