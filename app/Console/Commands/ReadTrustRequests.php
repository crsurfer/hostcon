<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Output\OutputInterface;

#[Signature('hostino:trust-requests {reference?} {--reviewed : Marcar esta solicitud como revisada}')]
#[Description('Consultar avisos de seguridad y solicitudes de privacidad de Hostino')]
final class ReadTrustRequests extends Command
{
    public function handle(): int
    {
        $reference = $this->argument('reference');
        $requests = DB::table('trust_requests');

        if ($reference === null) {
            $pending = $requests->whereNull('reviewed_at')->orderBy('id')->limit(50)
                ->get(['id', 'category', 'created_at']);
            $this->table(['Referencia', 'Categoría', 'Recibido'], $pending->map(fn ($row) => (array) $row)->all());

            return self::SUCCESS;
        }

        $request = $requests->where('id', $reference)->first();
        if ($request === null) {
            $this->error('No se encontró la solicitud.');

            return self::FAILURE;
        }

        if ($this->option('reviewed')) {
            $requests->whereNull('reviewed_at')->update(['reviewed_at' => now()]);
            $this->info('Solicitud marcada como revisada.');

            return self::SUCCESS;
        }

        $request->email = Crypt::decryptString($request->email);
        $request->message = Crypt::decryptString($request->message);
        $json = json_encode($request, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $this->output->writeln($json, OutputInterface::OUTPUT_RAW);

        return self::SUCCESS;
    }
}
