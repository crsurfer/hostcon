<?php

namespace App\Services;

use App\Models\StorefrontOrder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\ApiErrorException;

final class StorefrontCheckout
{
    public function __construct(private readonly Billing $billing) {}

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
        if (! $this->available()) {
            return;
        }
        if (in_array($event, ['customer.subscription.created', 'customer.subscription.updated', 'customer.subscription.deleted', 'invoice.payment_failed', 'invoice.paid'], true)) {
            $this->reconcileSubscription($event, $session);

            return;
        }
        if (! in_array($event, ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.expired'], true)) {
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
                || ! is_string($session['subscription'] ?? null) || ! str_starts_with($session['subscription'], 'sub_')
                || ($order->stripe_subscription_id !== null && $order->stripe_subscription_id !== $session['subscription'])) {
                return;
            }

            $order->update([
                'status' => 'paid', 'stripe_session_id' => $session['id'],
                'stripe_subscription_id' => $session['subscription'],
                'subscription_status' => $order->subscription_status ?? 'active',
                'paid_at' => now(), 'domain_expires_at' => null, 'subscription_check_at' => now()->addDay(),
                'registration_due_at' => CloudflareDns::isCustomerDomain($order->domain) ? now() : null,
            ]);
        });
    }

    public function reconcileDueSubscriptions(): void
    {
        if (! $this->available()) {
            return;
        }

        $orders = StorefrontOrder::where('subscription_check_at', '<=', now())->where('status', 'paid')
            ->whereNotNull('stripe_subscription_id')->orderBy('subscription_check_at')->limit(10)->get();
        foreach ($orders as $order) {
            StorefrontOrder::whereKey($order->id)->where('subscription_check_at', '<=', now())
                ->update(['subscription_check_at' => now()->addHour()]);
            try {
                $this->syncSubscription($order->stripe_subscription_id, $order->id);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }

    private function reconcileSubscription(string $event, array $object): void
    {
        $id = str_starts_with($event, 'invoice.')
            ? ($object['subscription'] ?? data_get($object, 'parent.subscription_details.subscription'))
            : ($object['id'] ?? null);
        $orderId = data_get($object, 'metadata.storefront_order') ?? data_get($object, 'parent.subscription_details.metadata.storefront_order');
        if (! is_string($id) || ! str_starts_with($id, 'sub_') || ($object['livemode'] ?? null) !== false) {
            return;
        }

        $this->syncSubscription($id, is_string($orderId) ? $orderId : null);
    }

    private function syncSubscription(string $id, ?string $orderId): void
    {
        Cache::lock('storefront-subscription:'.$id, 120)->block(5, function () use ($id, $orderId): void {
            $order = StorefrontOrder::where('stripe_subscription_id', $id)->first();
            if (! $order && is_string($orderId)) {
                $order = StorefrontOrder::where('status', 'pending')->whereNull('stripe_subscription_id')->find($orderId);
            }
            if (! $order || ($orderId !== null && $orderId !== $order->id)) {
                return;
            }

            $customer = null;
            $stripe = $this->billing->stripe();
            if ($order->status === 'paid' && $order->subscription_status === null) {
                if (! $order->isSandboxDomain()) {
                    return;
                }
                $session = $stripe->checkout->sessions->retrieve($order->stripe_session_id);
                if ($session->livemode !== false || $session->id !== $order->stripe_session_id || $session->subscription !== $id
                    || $session->metadata?->storefront_order !== $order->id || $session->payment_status !== 'paid'
                    || $session->mode !== 'subscription' || $session->currency !== 'usd' || $session->amount_total !== $order->total_cents
                    || ! is_string($session->customer) || ! str_starts_with($session->customer, 'cus_')) {
                    Log::warning('Storefront checkout does not match historical order', ['order' => $order->id]);

                    return;
                }
                $customer = $session->customer;
            }

            $subscription = $stripe->subscriptions->retrieve($id);
            if ($subscription->id !== $id || $subscription->livemode !== false
                || ($customer !== null && $subscription->customer !== $customer)
                || $subscription->metadata?->storefront_order !== $order->id || ! is_string($subscription->status)) {
                Log::warning('Storefront subscription does not match order', ['order' => $order->id]);

                return;
            }

            DB::transaction(function () use ($order, $subscription, $id): void {
                $current = StorefrontOrder::lockForUpdate()->findOrFail($order->id);
                if ($current->stripe_subscription_id !== $id && ! ($current->status === 'pending' && $current->stripe_subscription_id === null)) {
                    return;
                }
                $current->update(['stripe_subscription_id' => $id, 'subscription_status' => $subscription->status,
                    'subscription_check_at' => in_array($subscription->status, ['canceled', 'incomplete_expired'], true) ? null : now()->addDay()]);
                if (! $current->hosted_site_id || $current->status !== 'paid') {
                    return;
                }

                $site = $current->hostedSite()->where('stripe_subscription_id', $id)->lockForUpdate()->first();
                $status = match ($subscription->status) {
                    'active' => 'active',
                    'canceled', 'incomplete_expired' => 'canceled',
                    default => 'inactive',
                };
                if ($status === 'canceled') {
                    $current->update(['hosted_site_id' => null]);
                }
                if ($site && $site->status !== $status) {
                    $site->update(['status' => $status, 'revision' => $site->revision + 1]);
                }
            });
        });
    }
}
