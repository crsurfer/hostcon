<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class EndpointHealth
{
    private const CACHE_KEY = 'hostino.endpoint-health.v1';

    public function __construct(private readonly CloudflareDns $dns, private readonly Billing $billing, private readonly DomainCatalog $catalog) {}

    public function latest(): ?array
    {
        return Cache::get(self::CACHE_KEY);
    }

    public function run(): array
    {
        $probes = ['database' => $this->probe(fn () => DB::selectOne('SELECT 1'))];
        $probes['stripe'] = $this->billing->available()
            ? $this->probe(fn () => $this->billing->stripe()->balance->retrieve()) : 'unconfigured';
        $probes['registrar'] = $this->catalog->hasRegistrar()
            ? $this->probe(fn () => $this->catalog->search('example.com')) : 'unconfigured';
        $zone = null;
        $probes['zones'] = 'unconfigured';
        if ($this->dns->configured()) {
            $probes['zones'] = $this->probe(function () use (&$zone): void {
                $zones = $this->dns->listZones();
                $zone = $zones[0]['id'] ?? null;
            });
        }
        $readers = [
            'records' => fn (string $id) => $this->dns->records($id, 1),
            'nameservers' => fn (string $id) => $this->dns->zone($id),
            'dnssec' => fn (string $id) => $this->dns->dnssec($id),
            'dns_settings' => fn (string $id) => $this->dns->settings($id),
            'dns_export' => fn (string $id) => $this->dns->export($id),
            'dns_analytics' => fn (string $id) => $this->dns->analytics($id, 1),
        ];
        foreach ($readers as $name => $reader) {
            $probes[$name] = is_string($zone) ? $this->probe(fn () => $reader($zone)) : 'unconfigured';
        }

        $targets = ['/' => 200, '/up' => 200, '/hosting' => 200, '/dominios' => 200, '/dominios/buscar' => 200,
            '/dashboard' => 200, '/login' => 200, '/register' => 200, '/ayuda' => 200, '/privacy' => 200, '/security' => 200,
            '/terms' => 200, '/trademark' => 200, '/privacy/choices' => 200, '/admin' => 302];
        $base = rtrim((string) config('app.url'), '/');
        $pages = [];
        foreach ($targets as $path => $expected) {
            $pages[$path] = $this->probe(
                fn () => Http::connectTimeout(2)->timeout(3)->withoutRedirecting()->get($base.$path)->throwUnlessStatus($expected),
            );
        }
        $report = ['checked_at' => now()->toIso8601String(), 'probes' => $probes, 'pages' => $pages];
        Cache::put(self::CACHE_KEY, $report, now()->addDay());

        return $report;
    }

    private function probe(callable $check): string
    {
        try {
            $check();

            return 'ok';
        } catch (HttpExceptionInterface $exception) {
            return $exception->getStatusCode() === 403 ? 'limited' : 'error';
        } catch (Throwable) {
            return 'error';
        }
    }
}
