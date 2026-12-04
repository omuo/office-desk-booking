<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Setting::allEffective()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'horario_inicio' => ['required', 'integer', 'between:0,23'],
            'horario_fin' => ['required', 'integer', 'between:1,24', 'gt:horario_inicio'],
            'antelacion_meses' => ['required', 'integer', 'between:1,12'],
            'prereserva_minutos' => ['required', 'integer', 'between:1,15'],
            'checkin_minutos' => ['required', 'integer', 'between:15,240'],
            'liberacion_fijos_hora' => ['required', 'date_format:H:i'],
            'correo_admin' => ['required', 'email', 'max:150'],
            'retencion_reservas_meses' => ['required', 'integer', 'between:1,60'],
            'retencion_auditoria_meses' => ['required', 'integer', 'between:6,60'],
            'dias_laborables' => ['required', 'array', 'min:1'], 'dias_laborables.*' => ['integer', 'between:1,7'],
        ], ['horario_fin.gt' => __('La hora de fin debe ser posterior a la de inicio.'), 'dias_laborables.required' => __('Marca al menos un día laborable.')]);
        $data['dias_laborables'] = array_values(array_map('intval', $data['dias_laborables']));
        sort($data['dias_laborables']);

        foreach ($data as $k => $v) {
            $v = is_numeric($v) && $k !== 'liberacion_fijos_hora' ? (int) $v : $v;   // arrays y textos se guardan tal cual
            if (Setting::get($k) !== $v) {
                Setting::set($k, $v);
            }
        }

        return back()->with('status', __('Parámetros guardados.'));
    }
}
