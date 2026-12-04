<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FloorPlan;
use App\Models\Profile;
use App\Services\PlanImage;
use App\Services\PlanImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class FloorPlanController extends Controller
{
    public function edit()
    {
        $plan = FloorPlan::current() ?? FloorPlan::create(['name' => 'Planta', 'active' => true]);
        $plan->load('desks.profile.department');

        return view('admin.plan', [
            'plan' => $plan,
            'profiles' => Profile::with('department')->active()->get()->sortBy('label'),
            'desksJson' => $plan->desks->map(fn ($d) => DeskController::toJson($d))->values(),
        ]);
    }

    public function updateImage(Request $request, PlanImage $images, PlanImporter $importer)
    {
        $request->validate([
            'image' => ['required', 'file', 'extensions:svg,png,jpg,jpeg', 'max:10240'],
            'name' => ['nullable', 'string', 'max:100'],
        ], ['image.extensions' => __('El plano debe ser un SVG, PNG o JPG.'), 'image.max' => __('El plano no puede superar 10 MB.')]);
        $plan = FloorPlan::current() ?? FloorPlan::create(['name' => 'Planta', 'active' => true]);
        $file = $request->file('image');

        try {
            if (strtolower($file->getClientOriginalExtension()) === 'svg') {
                $importer->background($plan, file_get_contents($file->getRealPath()));
                if ($request->filled('name')) {
                    $plan->update(['name' => $request->name]);
                }

                return back()->with('status', __('Plano actualizado. Los puestos conservan su posición relativa: revisa que encajen.'));
            }
            $img = $images->store($file);
        } catch (RuntimeException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }
        $old = $plan->image_path;
        $plan->update(['image_path' => $img['path'], 'width' => $img['width'], 'height' => $img['height']] + ($request->filled('name') ? ['name' => $request->name] : []));
        if ($old && $old !== $img['path']) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('status', __('Plano actualizado. Los puestos conservan su posición relativa: revisa que encajen.'));
    }

    /** Importar puestos desde CSV (codigo;x;y;w;h en unidades del plano). */
    public function importDesks(Request $request, PlanImporter $importer)
    {
        $request->validate(['csv' => ['required', 'file', 'extensions:csv,txt', 'max:1024']], ['csv.extensions' => __('El archivo debe ser un CSV.')]);
        try {
            $s = $importer->desks(FloorPlan::current() ?? FloorPlan::create(['name' => 'Planta', 'active' => true]), file_get_contents($request->file('csv')->getRealPath()), $request->boolean('prune'));
        } catch (RuntimeException $e) {
            return back()->withErrors(['csv' => $e->getMessage()]);
        }
        \App\Services\Audit::log('desks.imported', null, null, $s);

        return back()->with('status', $request->boolean('prune')
            ? __('Puestos importados: :created nuevos, :updated actualizados, :removed borrados y :deactivated desactivados por tener reservas.', $s)
            : __('Puestos importados: :created nuevos y :updated actualizados.', $s));
    }

    /** La imagen solo se sirve a usuarios con sesión completa (no es pública). */
    public function image(FloorPlan $plan)
    {
        abort_unless($plan->image_path && Storage::disk('local')->exists($plan->image_path), 404);

        return response()->file(Storage::disk('local')->path($plan->image_path), [
            'Cache-Control' => 'private, max-age=3600',
        ] + ($plan->isSvg() ? ['Content-Type' => 'image/svg+xml', 'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox"] : []));
    }
}
