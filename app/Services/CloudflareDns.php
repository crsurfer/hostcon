<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class CloudflareDns
{
    public const SIMPLE_TYPES = ['A', 'AAAA', 'CNAME', 'DNAME', 'MX', 'NS', 'PTR', 'TXT'];

    public const STRUCTURED_TYPES = ['CAA', 'CERT', 'DNSKEY', 'DS', 'HTTPS', 'LOC', 'NAPTR', 'SMIMEA', 'SRV', 'SSHFP', 'SVCB', 'TLSA', 'URI'];

    public const TYPES = [...self::SIMPLE_TYPES, ...self::STRUCTURED_TYPES];

    public const PROXY_TYPES = ['A', 'AAAA', 'CNAME'];

    public static function isCustomerDomain(string $domain): bool
    {
        $domain = strtolower(rtrim($domain, '.'));
        if (! str_contains($domain, '.') || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return false;
        }

        foreach (array_filter(['hostino.co', 'thisisepicstudio.com', parse_url((string) config('app.url'), PHP_URL_HOST)]) as $reserved) {
            if ($domain === $reserved || str_ends_with($domain, '.'.$reserved)) {
                return false;
            }
        }

        return true;
    }

    public function configured(): bool
    {
        return filled(config('hostcon.cloudflare_dns_token'));
    }

    public function zone(string $id): array
    {
        return $this->request('GET', "/zones/{$id}")['result'];
    }

    public function records(string $zone, int $page, array $filters = []): array
    {
        return $this->request('GET', "/zones/{$zone}/dns_records", ['page' => $page, 'per_page' => 50] + $filters);
    }

    public function change(string $method, string $zone, ?string $record = null, array $data = []): void
    {
        $path = "/zones/{$zone}/dns_records";
        $this->request($method, $record === null ? $path : "{$path}/{$record}", $data);
    }

    public function record(string $zone, string $record): array
    {
        return $this->request('GET', "/zones/{$zone}/dns_records/{$record}")['result'];
    }

    public function dnssec(string $zone, array $data = []): array
    {
        return $this->request($data === [] ? 'GET' : 'PATCH', "/zones/{$zone}/dnssec", $data)['result'];
    }

    public function settings(string $zone, array $data = []): array
    {
        return $this->request($data === [] ? 'GET' : 'PATCH', "/zones/{$zone}/dns_settings", $data)['result'];
    }

    public function listZones(): array
    {
        return $this->request('GET', '/zones', ['per_page' => 5])['result'];
    }

    public function analytics(string $zone, int $days = 7): array
    {
        $query = <<<'GRAPHQL'
            query ZoneDns($zone: string, $start: Date, $end: Date) {
                viewer {
                    zones(filter: { zoneTag: $zone }) {
                        total: dnsAnalyticsAdaptiveGroups(limit: 1, filter: { date_geq: $start, date_leq: $end }) { count }
                        types: dnsAnalyticsAdaptiveGroups(limit: 12, orderBy: [count_DESC], filter: { date_geq: $start, date_leq: $end }) {
                            count
                            dimensions { queryType }
                        }
                    }
                }
            }
            GRAPHQL;
        try {
            $response = $this->client()->post('/graphql', ['query' => $query, 'variables' => [
                'zone' => $zone, 'start' => now()->utc()->subDays($days - 1)->toDateString(), 'end' => now()->utc()->toDateString(),
            ]]);
        } catch (ConnectionException $exception) {
            throw new HttpException(503, 'Las métricas DNS no están disponibles.', $exception);
        }
        $metrics = $response->json('data.viewer.zones.0');
        abort_unless($response->successful() && empty($response->json('errors')) && is_array($metrics), 403,
            'Las métricas DNS requieren acceso a Analytics para esta zona.');

        return $metrics;
    }

    public function export(string $zone): string
    {
        try {
            $response = $this->client()->accept('text/plain')->get("/zones/{$zone}/dns_records/export");
        } catch (ConnectionException $exception) {
            throw new HttpException(503, 'No fue posible exportar la zona DNS.', $exception);
        }
        abort_unless($response->successful() && ! str_contains((string) $response->header('Content-Type'), 'application/json'), 503,
            'No fue posible exportar la zona DNS.');

        return $response->body();
    }

    public function import(string $zone, string $file, bool $proxy): array
    {
        try {
            $response = $this->client()->attach('file', $file, 'zone.txt')
                ->post("/zones/{$zone}/dns_records/import", ['proxied' => $proxy ? 'true' : 'false']);
        } catch (ConnectionException $exception) {
            throw new HttpException(503, 'No fue posible importar la zona DNS.', $exception);
        }

        return $this->result($response)['result'];
    }

    private function request(string $method, string $path, array $data = []): array
    {
        try {
            $response = $this->client()->send($method, $path, $data === [] ? [] : [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (ConnectionException $exception) {
            throw new HttpException(503, 'El servicio DNS no está disponible en este momento.', $exception);
        }

        return $this->result($response);
    }

    private function client(): PendingRequest
    {
        abort_unless($this->configured(), 503, 'La conexión DNS no está configurada.');

        return Http::baseUrl('https://api.cloudflare.com/client/v4')
            ->withToken((string) config('hostcon.cloudflare_dns_token'))->acceptJson()->connectTimeout(3)->timeout(8);
    }

    private function result(Response $response): array
    {
        if ($response->status() === 404) {
            abort(404, 'El recurso DNS ya no está disponible.');
        }
        abort_if(in_array($response->status(), [401, 403], true), 403, 'El proveedor no concedió permisos para esta operación.');

        abort_if($response->clientError() && in_array($response->status(), [400, 409, 422], true),
            422, 'El proveedor DNS rechazó el cambio. Revisá el nombre, el valor y los registros existentes.');
        abort_unless($response->successful() && $response->json('success') === true, 503,
            'El servicio DNS no está disponible en este momento.');

        return $response->json();
    }
}
