<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function index()
    {
        return view('admin.profiles.index', ['profiles' => Profile::with(['department', 'desks'])->withCount('users')->get()->sortBy('label')]);
    }

    public function create()
    {
        return view('admin.profiles.form', ['profile' => new Profile(['active' => true, 'color' => Profile::nextColor()]), 'departments' => Department::active()->orderBy('code')->get(), 'desks' => $this->planDesks()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($data, $request) {
            $profile = Profile::create($data + ['active' => true]);
            $this->syncDesks($profile, $request->input('desks', []));
        });

        return redirect()->route('admin.profiles.index')->with('status', __('Perfil creado.'));
    }

    public function edit(Profile $profile)
    {
        return view('admin.profiles.form', ['profile' => $profile, 'departments' => Department::orderBy('code')->get(), 'desks' => $this->planDesks()]);
    }

    public function update(Request $request, Profile $profile)
    {
        $data = $this->validated($request, $profile);
        if ((int) $data['department_id'] !== $profile->department_id && $profile->users()->exists()) {
            return back()->withInput()->withErrors(['department_id' => __('No se puede cambiar de departamento un perfil con usuarios asignados.')]);
        }
        DB::transaction(function () use ($profile, $data, $request) {
            $profile->update($data + ['active' => $request->boolean('active')]);
            $this->syncDesks($profile, $request->input('desks', []));
        });

        return redirect()->route('admin.profiles.index')->with('status', __('Perfil actualizado.'));
    }

    public function destroy(Profile $profile)
    {
        if ($profile->users()->exists()) {
            return back()->withErrors(['code' => __('No se puede borrar: tiene usuarios asignados.')]);
        }
        if ($profile->desks()->exists()) {
            return back()->withErrors(['code' => __('No se puede borrar: tiene puestos fijos. Quítaselos primero (pasarán a la pradera).')]);
        }
        $profile->delete();

        return redirect()->route('admin.profiles.index')->with('status', __('Perfil borrado.'));
    }

    /** Puestos del plano actual para la rejilla de selección. */
    private function planDesks()
    {
        $plan = FloorPlan::current();

        return $plan ? $plan->desks()->with('profile.department')->orderBy('number')->get() : collect();
    }

    /**
     * Los puestos marcados pasan a ser fijos de este perfil (aunque fueran de otro);
     * los que eran suyos y se desmarcan vuelven a la pradera. Cada cambio queda auditado por el observador.
     */
    private function syncDesks(Profile $profile, array $ids): void
    {
        $plan = FloorPlan::current();
        if (! $plan) {
            return;
        }
        $ids = array_map('intval', $ids);
        $profile->desks()->where('floor_plan_id', $plan->id)->whereNotIn('id', $ids)->get()
            ->each(fn (Desk $d) => $d->update(['type' => Desk::PRADERA, 'profile_id' => null]));
        Desk::where('floor_plan_id', $plan->id)->whereIn('id', $ids)->get()
            ->reject(fn (Desk $d) => $d->isFixed() && $d->profile_id === $profile->id)
            ->each(fn (Desk $d) => $d->update(['type' => Desk::FIXED, 'profile_id' => $profile->id]));
    }

    private function validated(Request $request, ?Profile $p = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        return $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'code' => ['required', 'regex:'.config('reservas.code_pattern'),
                Rule::unique('profiles')->where('department_id', $request->department_id)->ignore($p)],
            'name' => ['required', 'string', 'max:100'],
            'color' => ['nullable', Rule::in(array_keys(Profile::PALETTE))],
            'desks' => ['array'],
            'desks.*' => ['integer', 'exists:desks,id'],
        ], ['code.regex' => __('El código debe tener de 2 a 6 letras o números.'), 'code.unique' => __('Ya existe ese código de perfil en el departamento.')]);
    }
}
