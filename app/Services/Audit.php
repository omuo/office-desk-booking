<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Auditoría con encadenamiento: hash = sha256(hash_anterior + contenido canónico).
 * Modificar o borrar cualquier fila rompe la cadena y se detecta con audit:verify.
 */
class Audit
{
    /** Campos que nunca se registran. */
    public const SENSITIVE = ['password', 'remember_token', 'qr_token', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_timestep', 'token'];

    public static function log(string $action, ?Model $entity = null, ?array $old = null, ?array $new = null, string $result = 'ok', ?User $user = null, ?string $username = null): AuditLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
        $user ??= auth()->user();
        $now = Carbon::now('UTC');

        $row = [
            'ts_utc' => $now->format('Y-m-d H:i:s.u'),
            'ts_local' => $now->copy()->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s.u'),
            'user_id' => $user?->id,
            'username' => $user?->username ?? ($username !== null ? Str::limit($username, 60, '') : ($request ? null : 'sistema')),
            'ip' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'action' => $action,
            'entity_type' => $entity ? class_basename($entity) : null,
            'entity_id' => $entity?->getKey() !== null ? (string) $entity->getKey() : null,
            'old_values' => $old ? self::clean($old) : null,
            'new_values' => $new ? self::clean($new) : null,
            'result' => $result,
        ];

        return DB::transaction(function () use ($row) {
            $head = DB::table('audit_chain')->where('id', 1)->lockForUpdate()->first();
            $row['prev_hash'] = $head->last_hash;
            $row['hash'] = self::hash($row);
            $log = AuditLog::create($row);
            DB::table('audit_chain')->where('id', 1)->update(['last_hash' => $row['hash'], 'last_id' => $log->id]);

            return $log;
        });
    }

    public static function clean(array $values): array
    {
        return collect($values)->except(self::SENSITIVE)->except(['updated_at', 'created_at'])->all();
    }

    /** Contenido canónico (orden y formato fijos) para calcular el hash. */
    public static function hash(array $row): string
    {
        $fields = ['ts_utc', 'ts_local', 'user_id', 'username', 'ip', 'user_agent', 'action', 'entity_type', 'entity_id', 'old_values', 'new_values', 'result'];
        $canon = [];
        foreach ($fields as $f) {
            $v = $row[$f] ?? null;
            if (is_array($v)) {
                ksort($v);
                $v = json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
            $canon[] = $v === null ? '' : (string) $v;
        }

        return hash('sha256', $row['prev_hash'].'|'.implode('|', $canon));
    }

    /** Recorre la cadena. Devuelve null si está íntegra o el id de la primera fila alterada. */
    public static function verify(): ?int
    {
        $prev = null;
        foreach (AuditLog::query()->orderBy('id')->lazyById(500) as $log) {
            $row = $log->getAttributes();
            $row['old_values'] = $log->old_values;
            $row['new_values'] = $log->new_values;
            if ($prev !== null && $log->prev_hash !== $prev) {
                return $log->id;            // falta o se ha insertado una fila
            }
            if (self::hash($row) !== $log->hash) {
                return $log->id;            // contenido modificado
            }
            $prev = $log->hash;
        }

        return null;
    }
}
