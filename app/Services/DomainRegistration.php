<?php

namespace App\Services;

use App\Models\StorefrontOrder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class DomainRegistration
{
    public function __construct(private readonly DomainCatalog $catalog, private readonly CloudflareRegistrar $api) {}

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
                return 'La cuenta del registrador cambió. Contactá a soporte.';
            }
            try {
                if ($action === 'register' && ! $order->registrar_domain) {
                    $quote = $this->catalog->quote($order->domain);
                    if (! $quote || $quote['initial'] !== (int) $order->domain_cents || $quote['renewal'] !== (int) $order->renewal_cents) {
                        return $this->save($order, ['state' => 'unavailable'], 'Cambió la disponibilidad o el precio. No se solicitó el registro. Volvé a buscar el dominio.');
                    }
                    $data = ['state' => 'submitting', 'account' => $account];
                    $order->update(['registrar_domain' => $order->domain, 'domain_settings' => $data]);
                    $result = $this->api->register($order->domain);
                    $data['state'] = 'registering';
                } elseif ($order->registrar_domain !== $order->domain) {
                    return 'Primero solicitá el registro.';
                } elseif ($action === 'renew' && $state === 'registered' && $renew !== null) {
                    $data['state'] = 'updating';
                    $order->update(['domain_settings' => $data]);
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
        $data['state'] = 'registered';
        $data['registration'] = Arr::only($resource, ['status', 'auto_renew', 'created_at', 'expires_at', 'locked', 'privacy_mode']);
        $data['synced_at'] = now()->toIso8601String();

        return $this->save($order, $data, 'Datos actualizados desde Registrar Sandbox.');
    }

    private function save(StorefrontOrder $order, array $data, string $message): string
    {
        $order->domain_settings = array_merge($data, ['message' => $message]);
        $order->save();

        return $message;
    }
}
