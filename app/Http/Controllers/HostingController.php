<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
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
            $site = HostedSite::query()->firstOrCreate(['id' => $data['site_id']], $profile + ['owner_id' => $data['owner_id']]);
            abort_unless($site->owner_id === (int) $data['owner_id'], 409);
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
        $siteId = DB::transaction(function () use ($ticket): string {
            $key = hash('sha256', $ticket);
            $row = DB::table('hosting_handoffs')->where('token_hash', $key)->where('expires_at', '>', now())->lockForUpdate()->first();
            abort_if($row === null, 404);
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

    public function show(Request $request, Billing $billing): Response
    {
        $simulated = $billing->simulated();
        $site = $this->site($request);
        $intervals = $site->status === 'pending' ? [$site->interval] : ['monthly', 'yearly'];
        $checkoutAvailable = $simulated || $billing->available();

        return response()->view('hosting', [
            'site' => $site,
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
        abort_unless($subscription->metadata?->site_id === $site->getKey(), 403);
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
        if (isset($object['metadata']['storefront_order'])) {
            $storefront->accept($event->type, $object);
        } else {
            $billing->acceptEvent($event->type, $object);
        }

        return response()->noContent();
    }

    private function site(Request $request): HostedSite
    {
        return HostedSite::query()->findOrFail($request->session()->get('hosting.site_id', ''));
    }

    private function siteForForm(Request $request): HostedSite
    {
        $site = $this->site($request);
        abort_unless($request->input('site_id') === $site->getKey(), 409, 'Volvé a abrir el alojamiento de tu sitio desde EpicStudio.');

        return $site;
    }
}
