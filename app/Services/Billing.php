<?php

namespace App\Services;

use App\Models\HostedSite;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stripe\Checkout\Session;
use Stripe\StripeClient;

final class Billing
{
    public function __construct(private readonly MysiteBridge $bridge) {}

    public function simulated(): bool
    {
        return app()->environment(['local', 'testing']) && config('hostcon.simulate');
    }

    public function available(): bool
    {
        return filled(config('hostcon.stripe_secret')) && filled(config('hostcon.stripe_webhook_secret'));
    }

    public function stripe(): StripeClient
    {
        abort_unless($this->available(), 503);

        return new StripeClient((string) config('hostcon.stripe_secret'));
    }

    public function checkout(HostedSite $site, string $interval): string
    {
        $stripe = $this->stripe();
        $site = DB::transaction(function () use ($site, $interval): HostedSite {
            $locked = HostedSite::query()->lockForUpdate()->findOrFail($site->getKey());
            abort_if($locked->stripe_subscription_id !== null && $locked->status !== 'canceled', 409);
            if ($locked->checkout_key !== null && $locked->status !== 'canceled') {
                abort_unless($locked->interval === $interval, 409);

                return $locked;
            }
            $locked->update([
                'interval' => $interval, 'status' => 'pending', 'checkout_key' => (string) Str::ulid(),
                'checkout_expires_at' => now()->addHour(), 'stripe_session_id' => null, 'stripe_subscription_id' => null,
                'revision' => $locked->revision + 1,
            ]);

            return $locked;
        });

        if ($site->revision > $site->delivered_revision) {
            $this->bridge->notify($site);
        }

        $session = $site->stripe_session_id === null ? null : $stripe->checkout->sessions->retrieve($site->stripe_session_id);
        if ($session === null && $site->checkout_expires_at->isBefore(now()->addMinutes(31))) {
            $session = $this->recoverCheckout($stripe, $site);
            if ($session === null) {
                if ($site->checkout_expires_at->isBefore(now()->subMinute())) {
                    $this->apply($site, 'canceled', $site->checkout_key);

                    return route('hosting.show');
                }

                abort(409, 'El pago está en proceso. Volvé a intentar cuando venza la reserva.');
            }
            HostedSite::query()->whereKey($site->getKey())->where('checkout_key', $site->checkout_key)
                ->whereNull('stripe_session_id')->update(['stripe_session_id' => $session->id]);
        }
        if ($session !== null) {
            if ($session->status === 'expired') {
                $this->apply($site, 'canceled', $site->checkout_key);
            }

            return $session->status === 'open' && is_string($session->url) ? $session->url : route('hosting.show');
        }

        $yearly = $interval === 'yearly';
        $discounts = [];
        if ($yearly) {
            abort_unless(filled(config('hostcon.stripe_annual_coupon')), 503);
            $coupon = $stripe->coupons->retrieve(config('hostcon.stripe_annual_coupon'));
            abort_unless($coupon->valid && $coupon->duration === 'once' && $coupon->currency === 'usd'
                && $coupon->amount_off === config('hostcon.yearly') - config('hostcon.first_year'), 503);
            $discounts[] = ['coupon' => $coupon->id];
        }

        $metadata = ['site_id' => $site->getKey(), 'checkout_key' => $site->checkout_key];
        $session = $stripe->checkout->sessions->create([
            'mode' => 'subscription',
            'payment_method_types' => ['card'],
            'customer_email' => $site->email,
            'metadata' => $metadata,
            'subscription_data' => ['metadata' => $metadata],
            'discounts' => $discounts,
            'expires_at' => $site->checkout_expires_at->timestamp,
            'success_url' => route('hosting.show'),
            'cancel_url' => route('hosting.show'),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => 'usd', 'product_data' => ['name' => 'HOSTCON Hosting'],
                    'unit_amount' => config('hostcon.'.($yearly ? 'yearly' : 'monthly')),
                    'recurring' => ['interval' => $yearly ? 'year' : 'month'],
                ],
            ]],
        ], ['idempotency_key' => 'hostcon-'.$site->checkout_key]);
        HostedSite::query()->whereKey($site->getKey())->where('checkout_key', $site->checkout_key)
            ->update(['stripe_session_id' => $session->id]);

        return (string) $session->url;
    }

    private function recoverCheckout(StripeClient $stripe, HostedSite $site): ?Session
    {
        foreach ($stripe->checkout->sessions->all([
            'created' => [
                'gte' => $site->checkout_expires_at->subHour()->subMinute()->timestamp,
                'lte' => $site->checkout_expires_at->timestamp,
            ],
            'limit' => 100,
        ])->autoPagingIterator() as $session) {
            if ($session->metadata?->checkout_key === $site->checkout_key) {
                return $session;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $object */
    public function acceptEvent(string $type, array $object): void
    {
        if (! in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired',
            'customer.subscription.updated', 'customer.subscription.deleted'], true)) {
            return;
        }

        $key = data_get($object, 'metadata.checkout_key');
        $id = data_get($object, 'metadata.site_id');
        if (! is_string($key) || ! Str::isUlid($key) || ! is_string($id) || ! Str::isUlid($id)) {
            return;
        }
        Cache::lock('stripe-site:'.$id, 150)->block(3, function () use ($type, $object, $key, $id): void {
            $this->reconcileStripeEvent($type, $object, $key, $id);
        });
    }

    /** @param array<string, mixed> $object */
    private function reconcileStripeEvent(string $type, array $object, string $key, string $id): void
    {
        $site = HostedSite::query()->whereKey($id)->where('checkout_key', $key)->first();
        if ($site === null) {
            return;
        }
        if ($type === 'checkout.session.expired') {
            if ($site->status === 'pending' && $site->stripe_session_id === ($object['id'] ?? null)) {
                $this->apply($site, 'canceled', $key);
            }

            return;
        }

        $isCheckout = str_starts_with($type, 'checkout.session.');
        if ($isCheckout) {
            if (($object['payment_status'] ?? null) !== 'paid' || ($object['mode'] ?? null) !== 'subscription'
                || ($object['currency'] ?? null) !== 'usd' || ! is_string($object['id'] ?? null)
                || ($site->stripe_session_id !== null && $site->stripe_session_id !== ($object['id'] ?? null))) {
                return;
            }
            $subscriptionId = $object['subscription'] ?? null;
        } else {
            $subscriptionId = $object['id'] ?? null;
            if ($subscriptionId !== $site->stripe_subscription_id) {
                return;
            }
        }
        if (! is_string($subscriptionId)) {
            return;
        }
        $subscription = $this->stripe()->subscriptions->retrieve($subscriptionId);
        if ($subscription->metadata?->checkout_key !== $key || $subscription->metadata?->site_id !== $id) {
            return;
        }
        $status = match ($subscription->status) {
            'active' => 'active',
            'canceled', 'incomplete_expired' => 'canceled',
            default => 'inactive',
        };
        $this->apply($site, $status, $key, $subscriptionId, $isCheckout ? $object['id'] : null);
    }

    public function simulate(HostedSite $site, string $status, string $interval): void
    {
        abort_unless($this->simulated() && $site->stripe_subscription_id === null && $site->checkout_key === null, 404);
        $this->apply($site, $status, null, interval: $interval);
    }

    private function apply(HostedSite $site, string $status, ?string $key, ?string $subscription = null, ?string $session = null, ?string $interval = null): void
    {
        $changed = DB::transaction(function () use ($site, $status, $key, $subscription, $session, $interval): HostedSite {
            $locked = HostedSite::query()->lockForUpdate()->findOrFail($site->getKey());
            if ($locked->checkout_key === $key && ($locked->stripe_subscription_id === null || $subscription === $locked->stripe_subscription_id)
                && ($locked->status !== $status || ($interval !== null && $locked->interval !== $interval))) {
                $locked->update([
                    'status' => $status, 'revision' => $locked->revision + 1,
                    'stripe_subscription_id' => $subscription ?? $locked->stripe_subscription_id,
                    'stripe_session_id' => $session ?? $locked->stripe_session_id,
                    'interval' => $interval ?? $locked->interval,
                ]);
            }

            return $locked;
        });
        if ($changed->revision > $changed->delivered_revision) {
            $this->bridge->notify($changed);
        }
    }
}
