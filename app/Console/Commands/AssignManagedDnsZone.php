<?php

namespace App\Console\Commands;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Models\User;
use App\Services\CloudflareDns;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hostino:assign-dns-zone {user : Hostino account ID} {zone : Provider zone ID} {domain : Verified customer domain}')]
#[Description('Assign a verified DNS zone to a Hostino account')]
final class AssignManagedDnsZone extends Command
{
    public function handle(CloudflareDns $dns): int
    {
        $user = User::query()->findOrFail($this->argument('user'));
        $id = (string) $this->argument('zone');
        $domain = strtolower((string) $this->argument('domain'));
        if (! preg_match('/\A[a-f0-9]{32}\z/', $id) || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! CloudflareDns::isCustomerDomain($domain) || HostedSite::query()->where('cloudflare_zone_id', $id)->exists()) {
            $this->error('La zona debe pertenecer a un dominio de cliente y estar sin asignar.');

            return self::FAILURE;
        }
        $remote = $dns->zone($id);
        if (($remote['name'] ?? null) !== $domain || ! in_array($remote['status'] ?? null, ['active', 'pending'], true)) {
            $this->error('La zona no coincide con el dominio indicado o no está habilitada.');

            return self::FAILURE;
        }

        $zone = ManagedDnsZone::query()->firstOrCreate(['cloudflare_zone_id' => $id], ['user_id' => $user->getKey(), 'managed_domain' => $domain]);
        if ((int) $zone->user_id !== (int) $user->getKey() || $zone->managed_domain !== $domain) {
            $this->error('La zona ya tiene otro titular.');

            return self::FAILURE;
        }
        $this->info('Zona DNS asignada a la cuenta de Hostino.');

        return self::SUCCESS;
    }
}
