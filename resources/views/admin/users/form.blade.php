@extends('admin.layout')
@section('title', $user->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('admin')
    <div class="grid gap-5 lg:grid-cols-3">
        <form class="card space-y-4 p-6 lg:col-span-2" method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
            @csrf @if ($user->exists) @method('PUT') @endif
            <h2 class="text-lg font-bold text-brand-900">{{ $user->exists ? 'Editar '.$user->username : 'Nuevo usuario' }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="username">Usuario de la empresa</label>
                    <input class="input" id="username" name="username" value="{{ old('username', $user->username) }}" required autocapitalize="none" placeholder="mruiz">
                </div>
                <div>
                    <label class="label" for="email">Correo electrónico <span class="font-normal text-slate-400">(opcional)</span></label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email', $user->email) }}" aria-describedby="email-help">
                    <p class="muted mt-1" id="email-help">Sin correo no recibe avisos ni puede recuperar la contraseña por su cuenta.</p>
                </div>
                <div>
                    <label class="label" for="department_id">Departamento</label>
                    <select class="input" id="department_id" name="department_id" required>
                        <option value="">Selecciona…</option>
                        @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $user->department_id) == $d->id)>{{ $d->code }} · {{ $d->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="profile_id">Perfil (puesto fijo)</label>
                    <select class="input" id="profile_id" name="profile_id" data-depends-on="department_id">
                        <option value="">Sin perfil</option>
                        @foreach ($profiles as $p)<option value="{{ $p->id }}" data-department="{{ $p->department_id }}" @selected(old('profile_id', $user->profile_id) == $p->id)>{{ $p->label }} · {{ $p->name }}</option>@endforeach
                    </select>
                    <p class="muted mt-1" data-empty-hint hidden>Este departamento no tiene perfiles.</p>
                </div>
                <div>
                    <label class="label" for="role">Rol</label>
                    <select class="input" id="role" name="role">
                        <option value="user" @selected(old('role', $user->role) === 'user')>Usuario</option>
                        <option value="admin" @selected(old('role', $user->role) === 'admin')>Administrador</option>
                    </select>
                </div>
                @if ($user->exists)
                    <label class="flex items-center gap-3 self-end pb-2.5">
                        <input type="hidden" name="active" value="0">
                        <input class="checkbox" type="checkbox" name="active" value="1" @checked(old('active', $user->active))>
                        <span class="text-sm font-medium">Usuario activo</span>
                    </label>
                @endif
            </div>
            @unless ($user->exists)
                <p class="alert alert-warn">Se generará una contraseña provisional que verás una sola vez.</p>
            @endunless
            <div class="flex gap-3 pt-2">
                <button class="btn-sm" type="submit">Guardar</button>
                <a class="btn-secondary" href="{{ route('admin.users.index') }}">Cancelar</a>
            </div>
        </form>

        @if ($user->exists && ! $user->is(auth()->user()))
            <div class="card space-y-4 p-6">
                <h2 class="text-lg font-bold text-brand-900">Seguridad</h2>
                <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" data-confirm="¿Generar una nueva contraseña provisional para {{ $user->username }}? Se cerrarán sus sesiones.">
                    @csrf
                    <button class="btn-secondary w-full" type="submit">Restablecer contraseña</button>
                    <p class="muted mt-1">Nueva contraseña provisional y cierre de sesiones.</p>
                </form>
                <form method="POST" action="{{ route('admin.users.reset-2fa', $user) }}" data-confirm="¿Restablecer el doble factor de {{ $user->username }}? Tendrá que activarlo de nuevo.">
                    @csrf
                    <button class="btn-danger w-full" type="submit" @disabled(! $user->hasTwoFactor())>Restablecer doble factor</button>
                    <p class="muted mt-1">Si ha perdido el móvil y los códigos de recuperación.</p>
                </form>
            </div>
        @endif
    </div>
@endsection
