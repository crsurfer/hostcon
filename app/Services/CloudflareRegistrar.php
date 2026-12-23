<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CloudflareRegistrar
{
    public function configured(bool $live = false): bool
    {
        return filled(config($live ? 'hostcon.registrar_live_token' : 'hostcon.registrar_sandbox_token'))
            && preg_match('/\A[a-f0-9]{32}\z/i', (string) config('hostcon.registrar_account_id')) === 1;
    }

    public function check(array $domains, bool $live = false): array
    {
        $result = $this->request('POST', 'domain-check', ['domains' => $domains], $live);

        return collect($result['domains'] ?? [])->keyBy('name')->all();
    }

    public function transferCheck(string $domain, string $code): bool
    {
        $entry = ['domain_name' => $domain];
        if ($code !== '') {
            $entry['auth_code'] = base64_encode($code);
        }
        $result = $this->request('POST', 'domain-transfer-check', ['domains' => [$entry]], true);
        $status = $result['domains'][$domain]['transferable'] ?? null;
        abort_unless(is_bool($status), 502, 'No se pudo confirmar la elegibilidad.');

        return $status;
    }

    public function register(string $domain, bool $live = false): array
    {
        $payload = ['domain_name' => $domain, 'years' => 1, 'auto_renew' => false];
        if (! $live) {
            $payload['contacts']['registrant'] = [
                'email' => 'hostino-qa@example.com',
                'phone' => '+1.2025550142',
                'postal_info' => [
                    'name' => 'Hostino Test',
                    'address' => [
                        'street' => '123 Example Street', 'city' => 'Austin', 'state' => 'TX',
                        'postal_code' => '78701', 'country_code' => 'US',
                    ],
                ],
            ];
        }

        return $this->request('POST', 'registrations', $payload, $live);
    }

    public function registration(string $domain, bool $live = false): array
    {
        $result = $this->request('GET', 'registrations/'.rawurlencode($domain), [], $live);
        abort_unless(($result['domain_name'] ?? null) === $domain, 502, 'El registrador devolvió otro dominio.');

        return $result;
    }

    public function renewal(string $domain, bool $enabled, bool $live = false): array
    {
        return $this->request('PATCH', 'registrations/'.rawurlencode($domain), ['auto_renew' => $enabled], $live);
    }

    public function progress(string $domain, bool $update = false, bool $live = false): array
    {
        $suffix = $update ? 'update-status' : 'registration-status';

        return $this->request('GET', 'registrations/'.rawurlencode($domain).'/'.$suffix, [], $live);
    }

    private function request(string $method, string $path, array $data, bool $live): array
    {
        abort_unless($this->configured($live), 503, 'Falta configurar el acceso al registrador.');
        $account = config('hostcon.registrar_account_id');
        $service = $live ? 'registrar' : 'registrar-sandbox';
        $token = config($live ? 'hostcon.registrar_live_token' : 'hostcon.registrar_sandbox_token');
        try {
            $response = Http::withToken($token)->acceptJson()->withoutRedirecting()->connectTimeout(4)->timeout(18)
                ->send($method, "https://api.cloudflare.com/client/v4/accounts/{$account}/{$service}/{$path}", $data ? ['json' => $data] : []);
        } catch (ConnectionException) {
            throw new HttpException(503, 'No recibimos respuesta. Consultá el estado antes de volver a intentar.');
        }
        if (! $response->successful() || $response->json('success') !== true || ! is_array($response->json('result'))) {
            $status = $response->status();
            throw new HttpException($status >= 400 ? $status : 502, match ($status) {
                401,403 => 'El registrador no concedió los permisos necesarios.',
                400,422 => 'El registrador rechazó la solicitud. Revisá el contacto, la extensión y los requisitos de registro.',
                404 => 'El registrador todavía no encuentra esta operación.',
                409 => 'El dominio ya tiene una operación en curso o un registro anterior.',
                429 => 'Se alcanzó el límite de consultas. Volvé a intentar en unos minutos.',
                default => 'El registrador no pudo confirmar la operación. Consultá el estado más tarde.',
            });
        }

        return $response->json('result');
    }
}
