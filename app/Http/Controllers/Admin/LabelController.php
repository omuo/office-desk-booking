<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LabelController extends Controller
{
    /** Hoja imprimible con una etiqueta (código, perfil si es fijo, y QR) por puesto. */
    public function index(Request $request)
    {
        $desks = FloorPlan::current()?->desks()->with('profile.department')
            // Filtro por columnas: del 3 al 5 → puestos 3A…5D
            ->when($request->desde, fn ($q, $v) => $q->where('number', '>=', (int) $v * 100))
            ->when($request->hasta, fn ($q, $v) => $q->where('number', '<=', (int) $v * 100 + 99))
            ->get() ?? collect();
        Audit::log('labels.printed', null, null, ['count' => $desks->count()]);

        return view('admin.labels', ['desks' => $desks]);
    }

    /** Si una etiqueta se ha copiado o perdido, se invalida su QR y se genera otro. */
    public function regenerate(Desk $desk)
    {
        $desk->forceFill(['qr_token' => Str::random(32)])->save();
        Audit::log('desk.qr_regenerated', $desk);

        return redirect()->route('admin.plan', ['puesto' => $desk->id])->with('status', __('Nuevo QR para el puesto :code: imprime y sustituye su etiqueta.', ['code' => $desk->code]));
    }
}
