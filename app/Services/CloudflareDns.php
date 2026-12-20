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

    public function connectSite(string $id, string $domain, string $target, string $verification): void
    {
        $zone = $this->zone($id);
        abort_unless(($zone['name'] ?? '') === $domain && ($zone['status'] ?? '') === 'active', 409, 'La zona no está activa o no coincide con el dominio.');
        $changes = [];
        foreach ([$domain => 'CNAME', 'www.'.$domain => 'CNAME', '_epic-verify.'.$domain => 'TXT'] as $name => $type) {
            $content = $type === 'TXT' ? $verification : $target;
            $found = false;
            $existing = $this->records($id, 1, ['name' => $name]);
            abort_if(($existing['result_info']['total_pages'] ?? 1) > 1, 409, 'Revisá los registros existentes antes de conectar el sitio.');
            foreach ($existing['result'] as $record) {
                if (strtolower($record['name']) !== $name) {
                    continue;
                }
                if ($record['type'] === $type && trim($record['content'], '"') === $content) {
                    $found = true;
                } elseif (in_array($record['type'], ['A', 'AAAA', 'CNAME', 'NS'], true) || ($type === 'TXT' && $record['type'] === 'TXT')) {
                    abort(409, 'Ya existe un registro incompatible en '.$name.'. No se modificó la zona.');
                }
            }
            if (! $found) {
                $changes[] = ['name' => $name, 'type' => $type, 'content' => $content, 'ttl' => 1] + ($type === 'CNAME' ? ['proxied' => false] : []);
            }
        }
        if ($changes) {
            $this->request('POST', "/zones/{$id}/dns_records/batch", ['posts' => $changes]);
        }
    }

    public function findCustomerZone(string $domain, string $account): ?array
    {
        $zones = $this->request('GET', '/zones', ['name' => $domain, 'account.id' => $account])['result'];

        return collect($zones)->first(fn (array $zone): bool => ($zone['name'] ?? null) === $domain
            && ($zone['account']['id'] ?? null) === $account && ($zone['status'] ?? null) === 'active');
    }

    /** @return array<string, list<string>> */
    public function publicRecords(string $domain): array
    {
        $records = [];
        foreach (['NS' => 2, 'MX' => 15, 'A' => 1, 'AAAA' => 28] as $type => $number) {
            try {
                $response = Http::accept('application/dns-json')->timeout(3)->withoutRedirecting()
                    ->get('https://cloudflare-dns.com/dns-query', ['name' => $domain, 'type' => $type]);
            } catch (ConnectionException) {
                throw new HttpException(503, 'No se pudo consultar el DNS público. Intentá más tarde.');
            }
            abort_if($response->json('Status') === 3, 404, 'No se encontró el dominio en el DNS público.');
            abort_unless($response->successful() && $response->json('Status') === 0, 503, 'No se pudo consultar el DNS público.');
            $records[$type] = collect($response->json('Answer', []))->whereStrict('type', $number)
                ->filter(fn (array $entry): bool => strtolower(rtrim($entry['name'], '.')) === $domain)
                ->pluck('data')->values()->all();
        }

        return $records;
    }

    public function platformZone(): array
    {
        $zones = $this->request('GET', '/zones', ['name' => 'hostino.co'])['result'];
        $matches = collect($zones)->whereStrict('name', 'hostino.co');
        abort_unless($matches->count() === 1, 403, 'No se pudo identificar la zona de Hostino.');
        $zone = $matches->first();

        return $this->zone($zone['id']);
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
