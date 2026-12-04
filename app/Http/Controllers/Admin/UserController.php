<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Profile;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with(['department', 'profile.department'])
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('username', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->department_id, fn ($q, $d) => $q->where('department_id', $d))
            ->when($request->estado === 'activos', fn ($q) => $q->where('active', true))
            ->when($request->estado === 'inactivos', fn ($q) => $q->where('active', false))
            ->orderBy('username')->paginate(25)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'departments' => Department::orderBy('code')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => User::ROLE_USER, 'active' => true])] + $this->options());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $password = $this->provisional();
        $user = User::create($data + ['password' => $password, 'must_change_password' => true, 'active' => true]);

        return redirect()->route('admin.users.index')->with('provisional', ['username' => $user->username, 'password' => $password, 'motivo' => 'alta']);
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user] + $this->options());
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validated($request, $user);
        $data['active'] = $request->boolean('active');

        if ($user->is($request->user()) && (! $data['active'] || $data['role'] !== User::ROLE_ADMIN)) {
            return back()->withInput()->withErrors(['role' => __('No puedes quitarte el rol de administrador ni desactivarte a ti mismo.')]);
        }
        if ($this->wouldLeaveNoAdmins($user, $data)) {
            return back()->withInput()->withErrors(['role' => __('Debe quedar al menos un administrador activo.')]);
        }

        $user->update($data);
        if (! $user->active) {
            $this->closeSessions($user);
        }

        return redirect()->route('admin.users.index')->with('status', __('Usuario :name actualizado.', ['name' => $user->username]));
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403, __('Usa “Cambiar contraseña” para tu propia cuenta.'));
        $password = $this->provisional();
        $user->forceFill(['password' => $password, 'must_change_password' => true])->save();
        $this->closeSessions($user);
        Audit::log('admin.password_reset', $user);

        return redirect()->route('admin.users.index')->with('provisional', ['username' => $user->username, 'password' => $password, 'motivo' => 'restablecimiento']);
    }

    public function resetTwoFactor(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_timestep' => null])->save();
        $this->closeSessions($user);
        Audit::log('admin.2fa_reset', $user);

        return redirect()->route('admin.users.index')->with('status', __('Doble factor de :name restablecido: lo activará de nuevo al entrar.', ['name' => $user->username]));
    }

    /* ---------------------------------------------------------------- */

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30', 'regex:/^[a-zA-Z0-9._-]{2,30}$/', Rule::unique('users')->ignore($user)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_USER])],
            'department_id' => ['required', 'exists:departments,id'],
            'profile_id' => ['nullable', 'exists:profiles,id'],
        ], ['username.regex' => __('El usuario solo admite letras, números, punto, guion y guion bajo.')]);

        if (! empty($data['profile_id']) && (int) Profile::find($data['profile_id'])->department_id !== (int) $data['department_id']) {
            throw \Illuminate\Validation\ValidationException::withMessages(['profile_id' => __('El perfil debe ser del mismo departamento que el usuario.')]);
        }
        $data['username'] = Str::lower($data['username']);
        $data['email'] = filled($data['email'] ?? null) ? Str::lower($data['email']) : null;
        $data['profile_id'] = ($data['profile_id'] ?? null) ?: null;

        return $data;
    }

    private function wouldLeaveNoAdmins(User $user, array $data): bool
    {
        $losesAdmin = $user->isAdmin() && $user->active && ($data['role'] !== User::ROLE_ADMIN || ! $data['active']);

        return $losesAdmin && User::where('role', User::ROLE_ADMIN)->where('active', true)->where('id', '!=', $user->id)->doesntExist();
    }

    private function options(): array
    {
        return [
            'departments' => Department::active()->orderBy('code')->get(),
            'profiles' => Profile::with('department')->active()->orderBy('code')->get(),
        ];
    }

    private function provisional(): string
    {
        return Str::password(14, symbols: false);
    }

    private function closeSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
    }
}
