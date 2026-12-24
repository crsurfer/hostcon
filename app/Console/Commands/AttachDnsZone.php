<?php

namespace App\Console\Commands;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Services\CloudflareDns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hostino:attach-dns-zone {site} {zone} {domain}')]
#[Description('Attach a verified customer DNS zone to a Hostino site')]
final class AttachDnsZone extends Command
{
    public function handle(CloudflareDns $dns): int
    {
        $site = HostedSite::query()->findOrFail((string) $this->argument('site'));
        $id = (string) $this->argument('zone');
        $domain = strtolower((string) $this->argument('domain'));
        $platform = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (! $site->allowsManagedDns() || ! preg_match('/\A[a-f0-9]{32}\z/', $id)
            || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ManagedDnsZone::query()->where('cloudflare_zone_id', $id)->exists()
            || $domain === $platform || str_ends_with($domain, '.'.$platform)
            || $domain === 'hostino.co' || str_ends_with($domain, '.hostino.co')
            || $domain === 'thisisepicstudio.com' || str_ends_with($domain, '.thisisepicstudio.com')) {
            $this->error('Se requiere un dominio de cliente y un sitio con hosting pago activo.');

            return self::FAILURE;
        }

        $zone = $dns->zone($id);
        if (($zone['name'] ?? null) !== $domain || ($zone['status'] ?? null) !== 'active'
            || ($site->cloudflare_zone_id !== null && $site->cloudflare_zone_id !== $id)
            || ! HostedSite::query()->whereKey($site->getKey())
                ->where(fn ($query) => $query->whereNull('cloudflare_zone_id')->orWhere('cloudflare_zone_id', $id))
                ->update(['cloudflare_zone_id' => $id, 'managed_domain' => $domain])) {
            $this->error('La zona debe estar activa, coincidir con el dominio y pertenecer a este sitio.');

            return self::FAILURE;
        }

        $this->info('Zona DNS vinculada.');

        return self::SUCCESS;
    }
}
