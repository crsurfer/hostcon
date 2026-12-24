<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\StorefrontOrder;
use App\Services\Billing;
use App\Services\MysiteBridge;
use App\Services\StorefrontCheckout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;
use UnexpectedValueException;

final class HostingController extends Controller
{
    public function handoff(Request $request, MysiteBridge $bridge): JsonResponse
    {
        $bridge->authenticate($request);
        $data = $request->validate([
            'site_id' => ['required', 'ulid'],
            'owner_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:254'],
            'hostname' => ['required', 'string', 'max:253'],
        ]);
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($data, $token): void {
            $profile = Arr::only($data, ['name', 'email', 'hostname']);
            $profile['email'] = strtolower($profile['email']);
            $site = HostedSite::query()->firstOrCreate(['id' => $data['site_id']], $profile + ['owner_id' => $data['owner_id']]);
            abort_unless($site->owner_id === (int) $data['owner_id'], 409);
            if (strcasecmp($site->email, $profile['email']) !== 0) {
                abort_if($site->stripe_subscription_id !== null || $site->checkout_key !== null, 409);
                DB::table('hosting_handoffs')->where('site_id', $site->getKey())->delete();
                $site->user_id = null;
            }
            $site->fill($profile)->save();
            DB::table('hosting_handoffs')->insert([
                'token_hash' => hash('sha256', $token),
                'site_id' => $site->getKey(),
                'expires_at' => now()->addMinutes(5),
            ]);
        });

        return response()->json(['ticket' => $token], 201)->header('Cache-Control', 'no-store');
    }

    public function open(Request $request, string $ticket): RedirectResponse
    {
        $siteId = DB::transaction(function () use ($ticket, $request): string {
            $key = hash('sha256', $ticket);
            $row = DB::table('hosting_handoffs')->where('token_hash', $key)->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_if($row === null, 404);
            $site = HostedSite::query()->lockForUpdate()->findOrFail($row->site_id);
            $user = $request->user();
            abort_unless(strcasecmp($site->email, $user->email) === 0 && ($site->user_id === null || (int) $site->user_id === $user->getKey()), 403, __('Ingresá con el correo del propietario de Epic Studio.'));
            $site->update(['user_id' => $user->getKey(), 'email' => $user->email]);
            abort_unless(DB::table('hosting_handoffs')->where('token_hash', $key)->delete() === 1, 404);

            return $row->site_id;
        });
        $request->session()->regenerate(true);
        $request->session()->put('hosting.site_id', $siteId);

        return redirect()->route('hosting.show')->withHeaders([
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function select(Request $request): RedirectResponse
    {
        $data = $request->validate(['site_id' => ['required', 'ulid']]);
        abort_unless($request->user()->email_verified_at, 403);
        $site = HostedSite::forAccount($request)->findOrFail($data['site_id']);
        $request->session()->put('hosting.site_id', $site->getKey());

        return redirect()->route('hosting.show');
    }

    public function link(Request $request): RedirectResponse
    {
        $data = $request->validate(['order' => ['required', 'ulid']]);
        $site = $this->siteForForm($request);
        DB::transaction(function () use ($request, $data, $site): void {
            $order = StorefrontOrder::query()->where('user_id', $request->user()->getKey())->lockForUpdate()->findOrFail($data['order']);
            $current = HostedSite::forAccount($request)->lockForUpdate()->findOrFail($site->getKey());
            abort_unless($order->hasActiveSubscription() && $order->isSandboxDomain() && ! $order->hosted_site_id
                && ($current->status === 'canceled' || (! $current->stripe_subscription_id && ! $current->checkout_key && $current->status === 'inactive'))
                && ! StorefrontOrder::where('hosted_site_id', $current->getKey())->exists(), 409);
            $order->update(['hosted_site_id' => $current->getKey()]);
            $current->update(['status' => 'active', 'interval' => $order->interval, 'stripe_subscription_id' => $order->stripe_subscription_id, 'stripe_session_id' => $order->stripe_session_id, 'checkout_key' => null,
                'revision' => $current->revision + 1]);
        });

        return redirect()->route('hosting.show')->with('linked', true);
    }

    public function show(Request $request, Billing $billing): Response
    {
        $simulated = $billing->simulated();
        $site = $this->site($request);
        $intervals = $site->status === 'pending' ? [$site->interval] : ['monthly', 'yearly'];
        $checkoutAvailable = $simulated || $billing->available();

        return response()->view('hosting', [
            'site' => $site,
            'sites' => HostedSite::forAccount($request)->orderBy('name')->get(['id', 'name']),
            'availableOrders' => ($site->status === 'canceled' || ($site->status === 'inactive' && ! $site->stripe_subscription_id && ! $site->checkout_key))
                ? StorefrontOrder::where('user_id', $request->user()->getKey())->whereNull('hosted_site_id')->where('status', 'paid')
                    ->where('subscription_status', 'active')->whereNotNull('stripe_subscription_id')->where('stripe_session_id', 'like', 'cs_test_%')->get()
                : collect(),
            'simulated' => $simulated,
            'sandbox' => ! $simulated && $billing->available() && str_contains((string) config('hostcon.stripe_secret'), '_test_'),
            'checkoutAvailable' => $checkoutAvailable,
            'monthlyAvailable' => $checkoutAvailable && in_array('monthly', $intervals, true),
            'yearlyAvailable' => $checkoutAvailable && in_array('yearly', $intervals, true)
                && ($simulated || filled(config('hostcon.stripe_annual_coupon'))),
        ])->header('Cache-Control', 'no-store');
    }

    public function checkout(Request $request, Billing $billing): RedirectResponse
    {
        $site = $this->siteForForm($request);
        $interval = $request->validate(['interval' => ['required', 'in:monthly,yearly']])['interval'];
        if ($billing->simulated()) {
            $billing->simulate($site, 'active', $interval);

            return redirect()->route('hosting.show');
        }

        return redirect()->away($billing->checkout($site, $interval));
    }

    public function manage(Request $request, Billing $billing): RedirectResponse
    {
        $site = $this->siteForForm($request);
        if ($billing->simulated() && $site->stripe_subscription_id === null) {
            $billing->simulate($site, 'canceled', $site->interval);

            return redirect()->route('hosting.show');
        }
        abort_if($site->stripe_subscription_id === null, 404);
        $stripe = $billing->stripe();
        $subscription = $stripe->subscriptions->retrieve($site->stripe_subscription_id);
        $orderId = $subscription->metadata?->storefront_order;
        abort_unless($subscription->metadata?->site_id === $site->getKey() || ($orderId && StorefrontOrder::whereKey($orderId)
            ->where('user_id', $request->user()->getKey())->where('hosted_site_id', $site->getKey())
            ->where('stripe_subscription_id', $site->stripe_subscription_id)->exists()), 403);
        $portal = $stripe->billingPortal->sessions->create([
            'customer' => $subscription->customer, 'return_url' => route('hosting.show'),
        ]);

        return redirect()->away($portal->url);
    }

    public function stripe(Request $request, Billing $billing, StorefrontCheckout $storefront): Response
    {
        abort_unless($billing->available(), 404);
        try {
            $event = Webhook::constructEvent($request->getContent(), (string) $request->header('Stripe-Signature'),
                (string) config('hostcon.stripe_webhook_secret'));
        } catch (UnexpectedValueException|SignatureVerificationException) {
            abort(400);
        }
        abort_unless($event->livemode === str_contains(config('hostcon.stripe_secret'), '_live_'), 400);
        $object = $event->data->object->toArray();
        if (isset($object['metadata']['storefront_order']) || in_array($event->type, ['invoice.payment_failed', 'invoice.paid'], true)) {
            $storefront->accept($event->type, $object);
        } else {
            $billing->acceptEvent($event->type, $object);
        }

        return response()->noContent();
    }

    private function site(Request $request): HostedSite
    {
        return HostedSite::selected($request);
    }

    private function siteForForm(Request $request): HostedSite
    {
        $site = $this->site($request);
        abort_unless($request->input('site_id') === $site->getKey(), 409, 'Volvé a abrir el alojamiento de tu sitio desde EpicStudio.');

        app(MysiteBridge::class)->inventory($site);

        return $site;
    }
}
