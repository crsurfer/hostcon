<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CloudflareDns
{
    public const TYPES = ['A', 'AAAA', 'CNAME', 'MX', 'TXT'];

    public function configured(): bool
    {
        return filled(config('hostcon.cloudflare_dns_token'));
    }

    public function zone(string $id): array
    {
        return $this->request('GET', "/zones/{$id}")['result'];
    }

    public function records(string $zone, int $page): array
    {
        return $this->request('GET', "/zones/{$zone}/dns_records", ['page' => $page, 'per_page' => 50]);
    }

    public function change(string $method, string $zone, ?string $record = null, array $data = []): void
    {
        $path = "/zones/{$zone}/dns_records";
        $this->request($method, $record === null ? $path : "{$path}/{$record}", $data);
    }

    private function request(string $method, string $path, array $data = []): array
    {
        abort_unless($this->configured(), 503);

        try {
            $response = Http::baseUrl('https://api.cloudflare.com/client/v4')
                ->withToken((string) config('hostcon.cloudflare_dns_token'))
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(8)
                ->send($method, $path, $data === [] ? [] : [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (ConnectionException $exception) {
            throw new HttpException(503, 'El servicio DNS no está disponible en este momento.', $exception);
        }

        if ($response->status() === 404) {
            abort(404, 'El recurso DNS ya no está disponible.');
        }

        abort_if($response->clientError() && in_array($response->status(), [400, 409, 422], true),
            422, 'El proveedor DNS rechazó el cambio. Revisá el nombre, el valor y los registros existentes.');
        abort_unless($response->successful() && $response->json('success') === true, 503,
            'El servicio DNS no está disponible en este momento.');

        return $response->json();
    }
}
