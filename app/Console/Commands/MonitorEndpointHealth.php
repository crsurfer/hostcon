<?php

namespace App\Console\Commands;

use App\Services\EndpointHealth;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('hostino:health')]
#[Description('Record read-only health checks for the Hostino console')]
final class MonitorEndpointHealth extends Command
{
    public function handle(EndpointHealth $health): int
    {
        $report = $health->run();
        $this->info(json_encode($report, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
