<?php

namespace App\Services;

final class DomainCatalog
{
    private const EXTENSIONS = ['com', 'net', 'org', 'co', 'dev', 'app', 'xyz', 'shop'];

    public function __construct(private readonly CloudflareRegistrar $registrar) {}

    public function hasRegistrar(): bool
    {
        return $this->registrar->configured();
    }

    public function search(string $query): array
    {
        $label = explode('.', $query, 2)[0];
        $domains = array_values(array_unique([$query, ...array_map(fn (string $extension): string => $label.'.'.$extension, self::EXTENSIONS)]));

        return $this->lookup($domains);
    }

    public function quote(string $domain, bool $live = false): ?array
    {
        $quote = $this->lookup([$domain], $live)[0];

        return $quote['available'] ? $quote : null;
    }

    private function lookup(array $domains, bool $live = false): array
    {
        if (! $live && ! $this->hasRegistrar()) {
            abort_unless(config('hostcon.storefront_qa'), 503);

            return array_map(function (string $domain): array {
                $extension = explode('.', $domain, 2)[1];
                $price = match ($extension) {
                    'co', 'shop' => 2499,
                    'app', 'dev' => 1799,
                    default => 1299,
                };

                return ['name' => $domain, 'available' => in_array($extension, self::EXTENSIONS, true), 'initial' => $price, 'renewal' => $price];
            }, $domains);
        }

        $results = $this->registrar->check($domains, $live);

        return array_map(function (string $domain) use ($results): array {
            $result = $results[$domain] ?? null;
            $initial = $this->cents(data_get($result, 'pricing.registration_cost'));
            $renewal = $this->cents(data_get($result, 'pricing.renewal_cost'));

            return ['name' => $domain, 'available' => data_get($result, 'registrable') === true
                && strtolower((string) data_get($result, 'pricing.currency')) === 'usd'
                && data_get($result, 'tier') === 'standard' && $initial !== null && $renewal !== null,
                'initial' => $initial, 'renewal' => $renewal];
        }, $domains);
    }

    private function cents(mixed $amount): ?int
    {
        if (! is_string($amount) || ! preg_match('/\A(\d{1,5})(?:\.(\d{1,2}))?\z/', $amount, $parts)) {
            return null;
        }

        $cents = (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');

        return $cents > 0 ? $cents : null;
    }
}
