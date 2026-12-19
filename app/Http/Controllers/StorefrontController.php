<?php

namespace App\Http\Controllers;

use App\Models\StorefrontOrder;
use App\Services\DomainCatalog;
use App\Services\StorefrontCheckout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class StorefrontController extends Controller
{
    public function __construct(private readonly DomainCatalog $catalog) {}

    public function search(Request $request): Response|RedirectResponse
    {
        $q = strtolower(trim($request->string('q')->toString(), " \n\r\t\v\0."));
        $domains = [];
        $message = null;
        if ($q !== '') {
            if (! preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z][a-z0-9]{1,15}){0,2}\z/', $q)) {
                $message = 'Ingresá un nombre como tunegocio o tunegocio.com.';
            } else {
                $q = str_contains($q, '.') ? $q : $q.'.com';
                try {
                    $domains = $this->catalog->search($q);
                } catch (HttpExceptionInterface $exception) {
                    $message = 'La consulta de dominios no está disponible en este momento. Probá de nuevo en unos minutos.';
                }
            }
        }

        return response()->view('storefront-search', ['search' => $q, 'domains' => $domains, 'message' => $message,
            'registrar' => $this->catalog->hasRegistrar()]);
    }

    public function select(Request $request): RedirectResponse
    {
        $domain = $request->validate(['domain' => ['required', 'string', 'max:100', 'regex:/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z][a-z0-9]{1,15}){1,2}\z/']])['domain'];
        $quote = $this->catalog->quote($domain);
        if ($quote === null) {
            return redirect()->route('storefront.search', ['q' => $domain])->withErrors(['domain' => 'Este dominio ya no está disponible para el carrito.']);
        }

        $current = $request->session()->get('storefront.cart');
        if (($current['name'] ?? null) !== $domain) {
            $request->session()->put('storefront.cart', $quote + ['key' => (string) Str::ulid()]);
        }

        return redirect()->route('storefront.plan');
    }

    public function plan(Request $request): Response|RedirectResponse
    {
        $cart = $request->session()->get('storefront.cart');

        return $cart ? $this->page('storefront-plan', ['cart' => $cart]) : redirect()->route('storefront.search');
    }

    public function choosePlan(Request $request): RedirectResponse
    {
        $interval = $request->validate(['interval' => ['required', 'in:monthly,yearly']])['interval'];
        $cart = $request->session()->get('storefront.cart');
        if (! $cart) {
            return redirect()->route('storefront.search');
        }
        if (($cart['interval'] ?? null) !== $interval) {
            $cart['key'] = (string) Str::ulid();
        }
        $cart['interval'] = $interval;
        $request->session()->put('storefront.cart', $cart);

        return redirect()->route('storefront.review');
    }

    public function review(Request $request, StorefrontCheckout $checkout): Response|RedirectResponse
    {
        $cart = $request->session()->get('storefront.cart');

        return isset($cart['interval']) ? $this->page('storefront-review', [
            'cart' => $cart, 'ready' => $checkout->available(), 'hosting' => $this->hostingCents($cart['interval']),
        ]) : redirect()->route('storefront.plan');
    }

    public function account(Request $request): RedirectResponse
    {
        $cart = $request->session()->get('storefront.cart');
        if (! isset($cart['interval'])) {
            return redirect()->route('storefront.plan');
        }

        $data = $request->validate([
            'terms' => ['accepted'],
            'account' => ['required', 'in:register,login'],
        ], ['terms.accepted' => 'Aceptá los términos y revisá la política de privacidad para continuar.']);
        $request->session()->put('storefront.accepted_cart', $cart['key']);

        return redirect()->route($data['account']);
    }

    public function checkout(Request $request, StorefrontCheckout $checkout): RedirectResponse
    {
        abort_unless($checkout->available(), 503);
        if (! $request->boolean('terms')) {
            $request->session()->forget('storefront.accepted_cart');
        }
        $request->validate(['confirmed' => ['accepted'], 'terms' => ['accepted']], [
            'terms.accepted' => 'Aceptá los términos y revisá la política de privacidad para continuar.',
            'confirmed.accepted' => 'Confirmá el total y las condiciones de renovación.',
        ]);
        $cart = $request->session()->get('storefront.cart');
        if (! isset($cart['interval'])) {
            return redirect()->route('storefront.plan');
        }
        $key = $cart['key'];
        $order = StorefrontOrder::query()->find($key);
        if ($order === null) {
            $quote = $this->catalog->quote($cart['name']);
            if ($quote === null || $quote['initial'] !== $cart['initial'] || $quote['renewal'] !== $cart['renewal']) {
                $request->session()->forget('storefront.cart');

                return redirect()->route('storefront.search', ['q' => $cart['name']])->withErrors(['domain' => 'La disponibilidad o el precio cambiaron. Elegí el dominio de nuevo para ver el precio actualizado.']);
            }

            $order = StorefrontOrder::query()->firstOrCreate(['id' => $key], [
                'user_id' => $request->user()->getKey(), 'domain' => $cart['name'], 'domain_cents' => $cart['initial'],
                'renewal_cents' => $cart['renewal'], 'interval' => $cart['interval'],
                'hosting_cents' => $this->hostingCents($cart['interval']),
                'hosting_renewal_cents' => (int) config('hostcon.'.$cart['interval']),
                'total_cents' => $cart['initial'] + $this->hostingCents($cart['interval']),
                'checkout_expires_at' => now()->addHour(),
            ]);
        }
        abort_unless((int) $order->user_id === (int) $request->user()->getKey(), 404);

        return redirect()->away($checkout->start($order, $request->user()->email));
    }

    public function order(Request $request, StorefrontOrder $order): Response
    {
        abort_unless((int) $order->user_id === (int) $request->user()->getKey(), 404);
        if (in_array($order->status, ['paid', 'expired'], true) && $request->session()->get('storefront.cart.key') === $order->getKey()) {
            $request->session()->forget('storefront.cart');
        }

        return $this->page('storefront-order', ['order' => $order]);
    }

    private function hostingCents(string $interval): int
    {
        return (int) config('hostcon.'.($interval === 'yearly' ? 'first_year' : 'monthly'));
    }

    private function page(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'no-store');
    }
}
