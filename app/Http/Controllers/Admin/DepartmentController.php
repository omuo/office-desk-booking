<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DepartmentController extends Controller
{
    public function index()
    {
        return view('admin.departments.index', ['departments' => Department::withCount(['users', 'profiles'])->orderBy('code')->get()]);
    }

    public function create() { return view('admin.departments.form', ['department' => new Department(['active' => true])]); }

    public function store(Request $request)
    {
        Department::create($this->validated($request) + ['active' => true]);

        return redirect()->route('admin.departments.index')->with('status', __('Departamento creado.'));
    }

    public function edit(Department $department) { return view('admin.departments.form', compact('department')); }

    public function update(Request $request, Department $department)
    {
        $department->update($this->validated($request, $department) + ['active' => $request->boolean('active')]);

        return redirect()->route('admin.departments.index')->with('status', __('Departamento actualizado. Las etiquetas se actualizan solas.'));
    }

    public function destroy(Department $department)
    {
        if ($department->users()->exists() || $department->profiles()->exists()) {
            return back()->withErrors(['code' => __('No se puede borrar: tiene usuarios o perfiles. Desactívalo en su lugar.')]);
        }
        $department->delete();

        return redirect()->route('admin.departments.index')->with('status', __('Departamento borrado.'));
    }

    private function validated(Request $request, ?Department $d = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->code))]);

        return $request->validate([
            'code' => ['required', 'regex:'.config('reservas.code_pattern'), Rule::unique('departments')->ignore($d)],
            'name' => ['required', 'string', 'max:100'],
        ], ['code.regex' => __('El código debe tener de 2 a 6 letras o números.')]);
    }
}
