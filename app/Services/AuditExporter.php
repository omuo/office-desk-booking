<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Carbon;

class AuditExporter
{
    public const COLUMNS = ['id', 'ts_utc', 'ts_local', 'user_id', 'username', 'ip', 'user_agent', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'result', 'prev_hash', 'hash'];

    /** Escribe en $handle las filas entre dos instantes locales (incluidos). Devuelve el nº de filas. */
    public function write($handle, Carbon $fromLocal, Carbon $toLocal): int
    {
        $d = config('reservas.audit_csv_delimiter');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM: Excel abre bien los acentos
        fputcsv($handle, self::COLUMNS, $d, '"', '');
        $n = 0;
        AuditLog::query()
            ->whereBetween('ts_local', [$fromLocal->format('Y-m-d H:i:s.u'), $toLocal->format('Y-m-d H:i:s.u')])
            ->orderBy('id')
            ->lazyById(1000)
            ->each(function (AuditLog $l) use ($handle, $d, &$n) {
                $r = $l->getAttributes();
                fputcsv($handle, array_map(fn ($c) => $r[$c] ?? '', self::COLUMNS), $d, '"', '');
                $n++;
            });

        return $n;
    }
}
