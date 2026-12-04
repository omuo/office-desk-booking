<?php

namespace App\Console\Commands;

use App\Services\Audit;
use App\Services\AuditExporter;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class AuditExport extends Command
{
    protected $signature = 'audit:export {--date= : Día a exportar (AAAA-MM-DD). Por defecto, ayer}';
    protected $description = 'Genera el CSV diario de auditoría fuera de la web';

    public function handle(AuditExporter $exporter): int
    {
        $tz = config('app.timezone');
        $day = $this->option('date') ? Carbon::parse($this->option('date'), $tz) : Carbon::yesterday($tz);
        $dir = config('reservas.audit_export_path');
        if (! is_dir($dir)) {
            mkdir($dir, 0700, true);
        }
        $file = $dir.'/audit-'.$day->format('Y-m-d').'.csv';
        $h = fopen($file, 'w');
        $n = $exporter->write($h, $day->copy()->startOfDay(), $day->copy()->endOfDay());
        fclose($h);
        chmod($file, 0600);

        Audit::log('audit.exported', null, null, ['file' => basename($file), 'rows' => $n]);
        $this->info("$n filas exportadas en $file");

        return self::SUCCESS;
    }
}
