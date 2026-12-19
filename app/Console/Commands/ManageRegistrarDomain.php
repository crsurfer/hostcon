<?php

namespace App\Console\Commands;

use App\Services\CloudflareDns;
use App\Services\CloudflareRegistrar;
use App\Services\DomainCatalog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Signature('hostino:registrar {action : check, register, status, show, renew-on, renew-off, update-status or link-dns} {domain} {--live : Use the real Cloudflare Registrar account} {--user= : Verified Hostino account ID for link-dns}')]
#[Description('Check or manage a Cloudflare registration. Real purchases require interactive confirmation.')]
final class ManageRegistrarDomain extends Command
{
    public function handle(CloudflareRegistrar $api, DomainCatalog $catalog, CloudflareDns $dns): int
    {
        $live = (bool) $this->option('live');
        $domain = strtolower(trim($this->argument('domain')));
        $action = $this->argument('action');
        if (! $api->configured($live) || ! CloudflareDns::isCustomerDomain($domain)) {
            $this->error('Verificá el dominio, la cuenta y el token del registrador.');

            return self::FAILURE;
        }
        $this->line($live ? 'CUENTA REAL' : 'Registrar Sandbox');
        try {
            if (in_array($action, ['check', 'register'], true)) {
                $quote = $catalog->quote($domain, $live);
                if (! $quote) {
                    $this->error('Dominio no disponible o sin precio confirmado.');

                    return self::FAILURE;
                }
                $this->line(sprintf('%s · 1 año US$%.2f · renovación US$%.2f', $domain, $quote['initial'] / 100, $quote['renewal'] / 100));
                if ($action === 'check') {
                    return self::SUCCESS;
                }
                if ($live && (! $this->input->isInteractive() || $this->ask('Compra no reembolsable con el contacto y medio de pago de la cuenta. Escribí el dominio para autorizarla') !== $domain)) {
                    return self::FAILURE;
                }
                if ($live && $catalog->quote($domain, true) !== $quote) {
                    $this->error('La disponibilidad o el precio cambió.');

                    return self::FAILURE;
                }
                $result = $api->register($domain, $live);
            } elseif ($action === 'link-dns') {
                if (! $live || ! ctype_digit((string) $this->option('user')) || ! $this->input->isInteractive()) {
                    return self::FAILURE;
                }
                $registration = $api->registration($domain, true);
                $zone = $dns->findCustomerZone($domain, config('hostcon.registrar_account_id'));
                if (($registration['status'] ?? null) !== 'active' || ! $zone || ! $this->confirm('¿Verificaste que la cuenta '.$this->option('user').' debe controlar el DNS real de '.$domain.'?')) {
                    return self::FAILURE;
                }

                return $this->call('hostino:assign-dns-zone', ['user' => $this->option('user'), 'zone' => $zone['id'], 'domain' => $domain]);
            } elseif (in_array($action, ['renew-on', 'renew-off'], true)) {
                if ($live && (! $this->input->isInteractive() || ! $this->confirm($action === 'renew-on' ? '¿Autorizar cargos automáticos de renovación para '.$domain.'?' : '¿Desactivar la renovación de '.$domain.'?'))) {
                    return self::FAILURE;
                }
                $result = $api->renewal($domain, $action === 'renew-on', $live);
            } elseif ($action === 'show') {
                $result = $api->registration($domain, $live);
            } elseif (in_array($action, ['status', 'update-status'], true)) {
                $result = $api->progress($domain, $action === 'update-status', $live);
            } else {
                return self::INVALID;
            }
            $this->line('Estado: '.($result['state'] ?? $result['status'] ?? 'sin confirmar'));
            foreach (['expires_at', 'privacy_mode', 'locked', 'auto_renew'] as $field) {
                if (isset($result[$field])) {
                    $this->line($field.' '.json_encode($result[$field]));
                }
            }

            return ($result['state'] ?? null) === 'failed' ? self::FAILURE : self::SUCCESS;
        } catch (HttpExceptionInterface $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
