<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class DomainCatalog
{
    private const EXTENSIONS = ['com', 'net', 'org', 'co', 'dev', 'app', 'xyz', 'shop'];

    public function hasRegistrar(): bool
    {
        return filled(config('hostcon.registrar_sandbox_token'))
            && preg_match('/\A[a-f0-9]{32}\z/i', (string) config('hostcon.registrar_account_id')) === 1;
    }

    public function search(string $query): array
    {
        $label = explode('.', $query, 2)[0];
        $domains = array_values(array_unique([$query, ...array_map(fn (string $extension): string => $label.'.'.$extension, self::EXTENSIONS)]));

        return $this->lookup($domains);
    }

    public function quote(string $domain): ?array
    {
        $quote = $this->lookup([$domain])[0];

        return $quote['available'] ? $quote : null;
    }

    private function lookup(array $domains): array
    {
        if (! $this->hasRegistrar()) {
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

        try {
            $account = config('hostcon.registrar_account_id');
            $response = Http::withToken((string) config('hostcon.registrar_sandbox_token'))->acceptJson()
                ->connectTimeout(3)->timeout(8)->post("https://api.cloudflare.com/client/v4/accounts/{$account}/registrar-sandbox/domain-check", ['domains' => $domains]);
        } catch (ConnectionException $exception) {
            throw new ServiceUnavailableHttpException(previous: $exception);
        }
        abort_unless($response->successful() && $response->json('success') === true, 503);
        $results = collect($response->json('result.domains') ?? [])->keyBy('name');

        return array_map(function (string $domain) use ($results): array {
            $result = $results->get($domain);
            $initial = $this->cents(data_get($result, 'pricing.registration_cost'));
            $renewal = $this->cents(data_get($result, 'pricing.renewal_cost'));

            return ['name' => $domain, 'available' => data_get($result, 'registrable') === true
                && strtolower((string) data_get($result, 'pricing.currency')) === 'usd'
                && data_get($result, 'tier') !== 'premium' && $initial !== null && $renewal !== null,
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
