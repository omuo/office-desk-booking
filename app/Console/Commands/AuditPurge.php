<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditPurge extends Command
{
    protected $signature = 'audit:purge';
    protected $description = 'Borra los registros de auditoría más antiguos que el plazo de retención';

    public function handle(): int
    {
        $months = (int) Setting::get('retencion_auditoria_meses');
        $limit = now('UTC')->subMonths($months)->format('Y-m-d H:i:s');
        $n = DB::table('audit_logs')->where('ts_utc', '<', $limit)->delete(); // único borrado permitido
        Audit::log('audit.purged', null, null, ['rows' => $n, 'older_than_months' => $months]);
        $this->info("$n registros purgados (más de $months meses).");

        return self::SUCCESS;
    }
}
