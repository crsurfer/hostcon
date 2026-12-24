<?php

namespace App\Services;

use App\Models\StorefrontOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DomainRegistration
{
    public function __construct(private readonly DomainCatalog $catalog, private readonly CloudflareRegistrar $api) {}

    public function reconcileDue(): void
    {
        if (! $this->api->configured()) {
            return;
        }

        $orders = StorefrontOrder::where('registration_due_at', '<=', now())
            ->where('status', 'paid')->orderBy('registration_due_at')->limit(25)->get();
        foreach ($orders as $order) {
            if (! $order->isSandboxDomain() || ! CloudflareDns::isCustomerDomain($order->domain)) {
                $order->update(['registration_due_at' => null]);

                continue;
            }
            try {
                $this->run($order, $order->registrar_domain ? 'sync' : 'register');
            } catch (\Throwable $exception) {
                report($exception);
                StorefrontOrder::whereKey($order->id)->where('registration_due_at', '<=', now())
                    ->update(['registration_due_at' => now()->addMinutes(5)]);
            }
        }
    }

    public function run(StorefrontOrder $order, string $action, ?bool $renew = null, ?int $owner = null): string
    {
        abort_unless($order->isSandboxDomain() && CloudflareDns::isCustomerDomain($order->domain), 404);
        if (! $this->api->configured()) {
            return 'Falta conectar Registrar Sandbox. El pago de prueba está guardado.';
        }

        return Cache::lock('registration:'.$order->domain, 60)->get(function () use ($order, $action, $renew, $owner): string {
            $order->refresh();
            abort_unless($order->isSandboxDomain() && ($owner === null || $order->domainOwnerId() === $owner), 404);
            $data = $order->domain_settings ?? [];
            $state = $data['state'] ?? 'new';
            $account = config('hostcon.registrar_account_id');
            if (isset($data['account']) && $data['account'] !== $account) {
                $order->update(['registration_due_at' => null]);
                Log::warning('Registrar account changed', ['order' => $order->id]);

                return 'La cuenta del registrador cambió. Contactá a soporte.';
            }
            try {
                if ($action === 'register' && ! $order->registrar_domain) {
                    $quote = $this->catalog->quote($order->domain);
                    if (! $quote || $quote['initial'] !== (int) $order->domain_cents || $quote['renewal'] !== (int) $order->renewal_cents) {
                        return $this->save($order, ['state' => 'unavailable'], 'Cambió la disponibilidad o el precio. No se solicitó el registro. Volvé a buscar el dominio.');
                    }
                    $data = ['state' => 'submitting', 'account' => $account];
                    $order->update(['registrar_domain' => $order->domain, 'domain_settings' => $data, 'registration_due_at' => now()->addMinute()]);
                    $result = $this->api->register($order->domain);
                    $data['state'] = 'registering';
                } elseif ($order->registrar_domain !== $order->domain) {
                    return 'Primero solicitá el registro.';
                } elseif ($action === 'renew' && $state === 'registered' && $renew !== null) {
                    $data['state'] = 'updating';
                    $order->update(['domain_settings' => $data, 'registration_due_at' => now()->addMinute()]);
                    $result = $this->api->renewal($order->domain, $renew);
                } elseif ($state === 'registered' || $state === 'sync') {
                    return $this->snapshot($order, $data, $this->api->registration($order->domain));
                } elseif (in_array($state, ['registering', 'updating', 'submitting'], true)) {
                    $result = $this->api->progress($order->domain, $state === 'updating');
                } else {
                    return 'El registrador no confirmó la solicitud. Contactá a soporte.';
                }

                if (($result['context']['domain_name'] ?? null) !== $order->domain) {
                    return $this->save($order, $data, 'No pudimos validar el dominio de la respuesta. Consultá el estado nuevamente.');
                }
                if (($result['state'] ?? '') === 'succeeded') {
                    $data['state'] = 'sync';
                    $resource = $result['context']['registration'] ?? null;

                    return $this->snapshot($order, $data, $resource ?? $this->api->registration($order->domain));
                }
                if (($result['state'] ?? '') === 'failed') {
                    $data['state'] = $data['state'] === 'updating' ? 'registered' : 'failed';

                    return $this->save($order, $data, 'El registrador rechazó la operación. No se aplicó el cambio.');
                }

                return $this->save($order, $data, in_array($result['state'] ?? '', ['action_required', 'blocked'], true)
                    ? 'El registrador requiere intervención. Contactá a soporte.' : 'Solicitud en curso. Actualizá el estado en unos segundos.');
            } catch (UniqueConstraintViolationException) {
                $order->refresh();

                return $this->save($order, ['state' => 'unavailable'], 'Este dominio ya tiene otro pedido en el registrador de prueba.');
            } catch (HttpExceptionInterface $exception) {
                if ($action === 'register' && ($data['state'] ?? null) === 'submitting' && in_array($exception->getStatusCode(), [400, 401, 403, 422, 429], true)) {
                    $order->registrar_domain = null;
                    $data = ['state' => 'new'];
                } elseif ($action === 'renew' && $state === 'registered' && $exception->getStatusCode() < 500) {
                    $data['state'] = 'registered';
                } elseif ($exception->getStatusCode() === 409 && ($data['state'] ?? null) === 'submitting') {
                    $data['state'] = 'failed';
                }

                return $this->save($order, $data, $exception->getMessage());
            }
        }) ?: 'Hay una operación en curso. Esperá unos segundos.';
    }

    private function snapshot(StorefrontOrder $order, array $data, array $resource): string
    {
        if (($resource['domain_name'] ?? null) !== $order->domain || ! is_bool($resource['auto_renew'] ?? null)) {
            return $this->save($order, $data, 'Respuesta incompleta del registrador. Actualizá el estado.');
        }
        $expiry = $resource['expires_at'] ?? null;
        $order->domain_expires_at = is_string($expiry) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $expiry) && strtotime($expiry) !== false
            ? Carbon::parse($expiry)->utc() : null;
        $data['state'] = ($resource['status'] ?? null) === 'active' && $order->domain_expires_at ? 'registered' : 'sync';
        $resource['expires_at'] = $order->domain_expires_at?->toIso8601String();
        $data['registration'] = Arr::only($resource, ['status', 'auto_renew', 'created_at', 'expires_at', 'locked', 'privacy_mode']);
        $data['synced_at'] = now()->toIso8601String();

        return $this->save($order, $data, 'Datos actualizados desde Registrar Sandbox.');
    }

    private function save(StorefrontOrder $order, array $data, string $message): string
    {
        $state = $data['state'] ?? 'new';
        $pending = in_array($state, ['new', 'submitting', 'registering', 'updating', 'sync'], true);
        $order->registration_attempts = $pending ? min(16, $order->registration_attempts + 1) : 0;
        $order->registration_due_at = $pending ? now()->addMinutes(min(60, 2 ** ($order->registration_attempts - 1))) : null;
        if ($order->registration_attempts === 8 || in_array($state, ['failed', 'unavailable'], true)) {
            Log::warning('Sandbox registration requires review', ['order' => $order->id, 'state' => $state]);
        }
        $order->domain_settings = array_merge($data, ['message' => $message]);
        $order->save();

        return $message;
    }
}
