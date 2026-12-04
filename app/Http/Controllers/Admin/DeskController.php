<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Desk;
use App\Models\FloorPlan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DeskController extends Controller
{
    /** Alta desde el editor (clic en el plano): devuelve JSON. */
    public function store(Request $request)
    {
        $plan = FloorPlan::current();
        $data = $request->validate(['x' => ['required', 'numeric', 'between:0,100'], 'y' => ['required', 'numeric', 'between:0,100']]);
        // Mismo tamaño que el resto de puestos (la mediana), para que encaje en las islas
        $w = $plan->desks()->pluck('width')->sort()->values();
        $h = $plan->desks()->pluck('height')->sort()->values();
        $desk = Desk::create(['floor_plan_id' => $plan->id, 'code' => $this->nextCode($plan), 'type' => Desk::PRADERA, 'pos_x' => $data['x'], 'pos_y' => $data['y']]
            + ($w->isNotEmpty() ? ['width' => $w[intdiv($w->count(), 2)], 'height' => $h[intdiv($h->count(), 2)]] : []));

        return response()->json(self::toJson($desk), 201);
    }

    public function update(Request $request, Desk $desk)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:8', 'regex:'.Desk::CODE_PATTERN, Rule::unique('desks')->where('floor_plan_id', $desk->floor_plan_id)->ignore($desk)],
            'name' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9-]+$/'],
            'type' => ['required', Rule::in([Desk::FIXED, Desk::PRADERA])],
            'profile_id' => ['nullable', 'required_if:type,fijo', 'exists:profiles,id'],
        ], ['code.unique' => __('Ya existe un puesto con ese código.'), 'code.regex' => __('El código debe ser como 1A, 13C o 045.'), 'profile_id.required_if' => __('Un puesto fijo necesita un perfil.'),
            'name.regex' => __('El nombre solo admite letras, números y guiones.')]);
        $data['code'] = strtoupper($data['code']);
        $desk->update($data + ['active' => $request->boolean('active')]);

        return redirect()->route('admin.plan', ['puesto' => $desk->id])->with('status', __('Puesto :code guardado.', ['code' => $desk->code]));
    }

    /** Mover (arrastrar en el editor): JSON. */
    public function move(Request $request, Desk $desk)
    {
        $data = $request->validate(['x' => ['required', 'numeric', 'between:0,100'], 'y' => ['required', 'numeric', 'between:0,100']]);
        $desk->update(['pos_x' => $data['x'], 'pos_y' => $data['y']]);

        return response()->json(self::toJson($desk));
    }

    public function destroy(Desk $desk)
    {
        if (\App\Models\Booking::where('desk_id', $desk->id)->exists()) {
            return redirect()->route('admin.plan', ['puesto' => $desk->id])->withErrors(['code' => __('Este puesto tiene reservas: desactívalo en lugar de borrarlo.')]);
        }
        $code = $desk->code;
        $desk->delete();

        return redirect()->route('admin.plan')->with('status', __('Puesto :code borrado.', ['code' => $code]));
    }

    /** Siguiente código libre para un puesto añadido a mano: N1, N2… (se cambia luego en el panel). */
    private function nextCode(FloorPlan $plan): string
    {
        $n = 1;
        while ($plan->desks()->where('code', 'N'.$n)->exists()) {
            $n++;
        }

        return 'N'.$n;
    }

    public static function toJson(Desk $d): array
    {
        $d->loadMissing('profile.department');

        return ['id' => $d->id, 'code' => $d->code, 'name' => $d->name, 'label' => $d->label, 'type' => $d->type, 'profile_id' => $d->profile_id,
            'color' => $d->isFixed() ? $d->profile?->color_hex : null,
            'x' => $d->pos_x, 'y' => $d->pos_y, 'w' => $d->width, 'h' => $d->height, 'active' => $d->active, 'scan' => route('desk.scan', $d->qr_token)];
    }
}
