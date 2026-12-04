<?php

namespace App\Console\Commands;

use App\Models\FloorPlan;
use App\Services\PlanImporter;
use Illuminate\Console\Command;
use RuntimeException;

/** Carga el plano (fondo SVG + puestos en CSV). Por defecto, el plano de ejemplo incluido en la app. */
class PlanImport extends Command
{
    protected $signature = 'plan:import
        {--svg= : Fondo del plano en SVG (por defecto, database/data/plano/plano-fondo.svg)}
        {--csv= : Puestos en CSV (por defecto, database/data/plano/puestos.csv)}
        {--prune : Quitar los puestos que no estén en el CSV}';

    protected $description = 'Carga el plano de la oficina (fondo SVG y puestos)';

    public function handle(PlanImporter $importer): int
    {
        $svg = $this->option('svg') ?: database_path('data/plano/plano-fondo.svg');
        $csv = $this->option('csv') ?: database_path('data/plano/puestos.csv');
        foreach ([$svg, $csv] as $f) {
            if (! is_readable($f)) {
                $this->error("No se puede leer $f");

                return self::FAILURE;
            }
        }
        $plan = FloorPlan::current() ?? FloorPlan::create(['name' => 'Oficina', 'active' => true]);
        try {
            $importer->background($plan, file_get_contents($svg));
            $s = $importer->desks($plan->refresh(), file_get_contents($csv), (bool) $this->option('prune'));
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info("Plano cargado ({$plan->width}×{$plan->height}). Puestos: {$s['created']} nuevos, {$s['updated']} actualizados"
            .($this->option('prune') ? ", {$s['removed']} borrados, {$s['deactivated']} desactivados" : '').'.');

        return self::SUCCESS;
    }
}
