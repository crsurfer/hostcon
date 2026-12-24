<?php

namespace App\Console\Commands;

use App\Notifications\RecoverPassword;
use App\Services\CloudflareRegistrar;
use App\Services\StorefrontCheckout;
use Illuminate\Console\Command;

final class Preflight extends Command
{
    protected $signature = 'hostino:preflight {--target=production}';

    protected $description = 'Validate the runtime and billing environment without issuing external requests';

    public function handle(StorefrontCheckout $checkout, CloudflareRegistrar $registrar): int
    {
        $target = $this->option('target');
        $https = static fn (string $key): bool => parse_url((string) config($key), PHP_URL_SCHEME) === 'https'
            && filled(parse_url((string) config($key), PHP_URL_HOST));
        $checks = [
            'environment' => in_array($target, ['staging', 'production'], true) && config('app.env') === $target,
            'debug' => config('app.debug') === false,
            'application' => filled(config('app.key')) && $https('app.url'),
            'session' => config('session.secure') === true && blank(config('session.domain')) && in_array(config('session.driver'), ['redis', 'database'], true),
            'cache' => in_array(config('cache.default'), ['database', 'redis'], true),
            'bridge' => $https('hostcon.mysite_url') && strlen((string) config('hostcon.bridge_secret')) >= 32,
            'checkout' => ! config('hostcon.simulate') && $checkout->available() && filled(config('hostcon.stripe_annual_coupon')),
            'sandbox_only' => $registrar->configured() && blank(config('hostcon.registrar_live_token')),
        ];
        if ($target === 'production') {
            $checks['recovery_email'] = RecoverPassword::available();
            $checks['dns'] = filled(config('hostcon.cloudflare_dns_token'));
        }
        foreach ($checks as $key => $ok) {
            $this->line(($ok ? 'OK ' : 'FAIL ').$key);
        }
        $this->warn('This release supports sandbox sales only.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
