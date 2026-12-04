<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Profile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Carga el plano: el fondo (SVG saneado) y los puestos desde un CSV con
 * codigo;x;y;w;h[;tipo;perfil] en las mismas unidades que el viewBox del SVG.
 * Los puestos se identifican por su código: si ya existen se actualiza su posición
 * (conservan id, reservas y QR); si no, se crean.
 */
class PlanImporter
{
    public function background(FloorPlan $plan, string $svg): void
    {
        $clean = SvgSanitizer::clean($svg);
        $path = 'plans/plan-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.svg';
        Storage::disk('local')->put($path, $clean['svg']);
        $old = $plan->image_path;
        $plan->update(['image_path' => $path, 'width' => $clean['width'], 'height' => $clean['height']]);
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }
    }

    /**
     * @param  bool  $prune  Quitar los puestos que no estén en el CSV (se borran si no tienen reservas; si las tienen, se desactivan).
     * @return array{created: int, updated: int, removed: int, deactivated: int}
     */
    public function desks(FloorPlan $plan, string $csv, bool $prune = false): array
    {
        if (! $plan->width || ! $plan->height) {
            throw new RuntimeException(__('Primero hay que cargar el fondo del plano: sin él no se pueden situar los puestos.'));
        }
        $rows = $this->parse($csv);
        $W = (float) $plan->width;
        $H = (float) $plan->height;
        $profiles = Profile::with('department')->get();
        $stats = ['created' => 0, 'updated' => 0, 'removed' => 0, 'deactivated' => 0];

        DB::transaction(function () use ($plan, $rows, $W, $H, $profiles, $prune, &$stats) {
            $codes = [];
            foreach ($rows as $n => $r) {
                $line = $n + 2;
                $code = strtoupper(trim($r['codigo'] ?? ''));
                if (! preg_match(Desk::CODE_PATTERN, $code)) {
                    throw new RuntimeException(__('Línea :line: código de puesto no válido (:code).', ['line' => $line, 'code' => $code]));
                }
                if (isset($codes[$code])) {
                    throw new RuntimeException(__('Línea :line: el puesto :code está repetido.', ['line' => $line, 'code' => $code]));
                }
                $codes[$code] = true;
                foreach (['x', 'y', 'w', 'h'] as $k) {
                    if (! isset($r[$k]) || ! is_numeric(str_replace(',', '.', $r[$k]))) {
                        throw new RuntimeException("Línea $line: falta el valor numérico \"$k\".");
                    }
                }
                [$x, $y, $w, $h] = array_map(fn ($k) => (float) str_replace(',', '.', $r[$k]), ['x', 'y', 'w', 'h']);
                $attrs = [
                    'pos_x' => round(($x + $w / 2) / $W * 100, 3), 'pos_y' => round(($y + $h / 2) / $H * 100, 3),
                    'width' => round($w / $W * 100, 3), 'height' => round($h / $H * 100, 3),
                ];
                // El perfil solo se aplica si viene relleno; si no, se respeta lo asignado en administración
                $profile = trim($r['perfil'] ?? '');
                if ($profile !== '') {
                    $p = $profiles->first(fn ($p) => strcasecmp($p->label, $profile) === 0 || strcasecmp($p->code, $profile) === 0);
                    if (! $p) {
                        throw new RuntimeException(__('Línea :line: no existe el perfil :profile.', ['line' => $line, 'profile' => $profile]));
                    }
                    $attrs += ['type' => Desk::FIXED, 'profile_id' => $p->id];
                }
                if (isset($r['activo']) && trim($r['activo']) !== '') {
                    $attrs['active'] = in_array(strtolower(trim($r['activo'])), ['1', 'si', 'sí', 'true'], true);
                }

                $desk = Desk::where('floor_plan_id', $plan->id)->where('code', $code)->first();
                if ($desk) {
                    $desk->update($attrs);
                    $stats['updated']++;
                } else {
                    Desk::create(['floor_plan_id' => $plan->id, 'code' => $code] + $attrs);
                    $stats['created']++;
                }
            }

            if ($prune) {
                foreach (Desk::where('floor_plan_id', $plan->id)->whereNotIn('code', array_keys($codes))->get() as $d) {
                    if (Booking::where('desk_id', $d->id)->exists()) {
                        $d->update(['active' => false]);
                        $stats['deactivated']++;
                    } else {
                        $d->delete();
                        $stats['removed']++;
                    }
                }
            }
        });

        return $stats;
    }

    /** @return array<int, array<string, string>> */
    private function parse(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);   // BOM de Excel
        $lines = preg_split('/\r\n|\r|\n/', trim($csv));
        if (count($lines) < 2) {
            throw new RuntimeException(__('El CSV está vacío.'));
        }
        $sep = substr_count($lines[0], ';') >= substr_count($lines[0], ',') ? ';' : ',';
        $head = array_map(fn ($h) => strtolower(trim($h)), str_getcsv($lines[0], $sep, '"', ''));
        foreach (['codigo', 'x', 'y', 'w', 'h'] as $req) {
            if (! in_array($req, $head, true)) {
                throw new RuntimeException("Al CSV le falta la columna \"$req\". Columnas necesarias: codigo, x, y, w, h.");
            }
        }
        if (count($lines) > 1001) {
            throw new RuntimeException(__('El CSV no puede tener más de 1000 puestos.'));
        }
        $rows = [];
        foreach (array_slice($lines, 1) as $l) {
            if (trim($l) === '') {
                continue;
            }
            $vals = str_getcsv($l, $sep, '"', '');
            $rows[] = array_combine($head, array_pad(array_slice($vals, 0, count($head)), count($head), ''));
        }

        return $rows;
    }
}
