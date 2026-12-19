<?php

namespace App\Services;

use App\Models\StorefrontOrder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\ApiErrorException;

final class StorefrontCheckout
{
    public function __construct(private readonly Billing $billing, private readonly DomainRegistration $registration) {}

    public function available(): bool
    {
        return (bool) config('hostcon.storefront_qa') && $this->billing->available()
            && ! $this->billing->simulated()
            && preg_match('/\A(?:sk|rk)_test_/', (string) config('hostcon.stripe_secret')) === 1;
    }

    public function start(StorefrontOrder $order, string $email): string
    {
        abort_unless($this->available(), 503);

        return Cache::lock('storefront-order:'.$order->getKey(), 60)->block(5, function () use ($order, $email): string {
            $order->refresh();
            if ($order->status === 'paid') {
                return route('storefront.order', $order);
            }

            $stripe = $this->billing->stripe();
            try {
                if ($order->stripe_session_id !== null) {
                    $session = $stripe->checkout->sessions->retrieve($order->stripe_session_id);

                    return $session->status === 'open' && is_string($session->url)
                        ? $session->url : route('storefront.order', $order);
                }
                abort_if($order->checkout_expires_at->isBefore(now()->addMinutes(31)), 409, 'Volvé a revisar el carrito para iniciar otra sesión.');
                $annual = $order->interval === 'yearly';
                $discounts = [];
                if ($annual) {
                    $couponId = config('hostcon.stripe_annual_coupon');
                    abort_unless(is_string($couponId) && $couponId !== '', 503);
                    $coupon = $stripe->coupons->retrieve($couponId);
                    abort_unless($coupon->valid && $coupon->duration === 'once' && $coupon->currency === 'usd'
                        && $coupon->amount_off === $order->hosting_renewal_cents - $order->hosting_cents, 503);
                    $discounts[] = ['coupon' => $coupon->id];
                }

                $metadata = ['storefront_order' => $order->getKey()];
                $session = $stripe->checkout->sessions->create([
                    'mode' => 'subscription',
                    'payment_method_types' => ['card'],
                    'customer_email' => $email,
                    'metadata' => $metadata,
                    'subscription_data' => ['metadata' => $metadata],
                    'expires_at' => $order->checkout_expires_at->timestamp,
                    'success_url' => route('storefront.order', $order),
                    'cancel_url' => route('storefront.review'),
                    'discounts' => $discounts,
                    'line_items' => [
                        ['quantity' => 1, 'price_data' => [
                            'currency' => 'usd', 'unit_amount' => $order->domain_cents,
                            'product_data' => ['name' => $order->domain.' · Registro de prueba por un año'],
                        ]],
                        ['quantity' => 1, 'price_data' => [
                            'currency' => 'usd', 'unit_amount' => $order->hosting_renewal_cents,
                            'recurring' => ['interval' => $annual ? 'year' : 'month'],
                            'product_data' => ['name' => 'Hostino Hosting'],
                        ]],
                    ],
                ], ['idempotency_key' => 'hostino-storefront-'.$order->getKey()]);
            } catch (ApiErrorException $exception) {
                report($exception);
                abort(503, 'Stripe no pudo iniciar el checkout. Volvé a intentarlo.');
            }

            abort_unless($session->livemode === false && is_string($session->url), 503);
            $order->update(['stripe_session_id' => $session->id]);

            return $session->url;
        });
    }

    public function accept(string $event, array $session): void
    {
        if (! $this->available() || ! in_array($event, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'], true)) {
            return;
        }

        DB::transaction(function () use ($event, $session): void {
            $order = StorefrontOrder::query()->lockForUpdate()->find(data_get($session, 'metadata.storefront_order'));
            if ($order === null || $order->status !== 'pending'
                || ($order->stripe_session_id !== null && $order->stripe_session_id !== ($session['id'] ?? null))
                || ($session['livemode'] ?? null) !== false
                || ! is_string($session['id'] ?? null) || ! str_starts_with($session['id'], 'cs_test_')) {
                return;
            }
            if ($event === 'checkout.session.expired') {
                $order->update(['status' => 'expired']);

                return;
            }
            if (($session['payment_status'] ?? null) !== 'paid' || ($session['mode'] ?? null) !== 'subscription'
                || ($session['currency'] ?? null) !== 'usd' || ($session['amount_total'] ?? null) !== $order->total_cents
                || ! is_string($session['subscription'] ?? null)) {
                return;
            }

            $order->update([
                'status' => 'paid', 'stripe_session_id' => $session['id'],
                'stripe_subscription_id' => $session['subscription'],
                'paid_at' => now(), 'domain_expires_at' => now()->addYearNoOverflow(),
            ]);
            if (filled(config('hostcon.registrar_sandbox_token')) && CloudflareDns::isCustomerDomain($order->domain)) {
                DB::afterCommit(fn (): string => $this->registration->run($order, 'register'));
            }
        });
    }
}
