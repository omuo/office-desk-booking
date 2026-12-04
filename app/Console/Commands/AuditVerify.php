<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Services\Audit;
use Illuminate\Console\Command;

class AuditVerify extends Command
{
    protected $signature = 'audit:verify';
    protected $description = 'Comprueba la integridad de la cadena de auditoría';

    public function handle(): int
    {
        $broken = Audit::verify();
        $total = AuditLog::count();
        if ($broken === null) {
            $this->info("Cadena íntegra: $total registros verificados.");

            return self::SUCCESS;
        }
        $this->error("CADENA ROTA en el registro id=$broken. Revisa ese registro y los cercanos.");
        Audit::log('audit.verify_failed', null, null, ['broken_id' => $broken], 'fail');

        return self::FAILURE;
    }
}
