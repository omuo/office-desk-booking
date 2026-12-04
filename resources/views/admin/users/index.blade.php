@extends('admin.layout')
@section('title', __('Usuarios'))
@section('admin')
    @if ($p = session('provisional'))
        <div class="card mb-5 border-l-4 border-amber-400 p-5">
            <p class="font-semibold text-brand-900">{{ $p['motivo'] === 'alta' ? __('Usuario creado') : __('Contraseña restablecida') }}: <span class="chip">{{ $p['username'] }}</span></p>
            <p class="muted mt-1">{{ __('Contraseña provisional (se muestra') }} <strong>{{ __('solo ahora') }}</strong>). {{ __('Comunícala por un canal seguro; el usuario deberá cambiarla y activar el doble factor al entrar.') }}</p>
            <p class="mt-3 select-all rounded-lg bg-slate-900 px-4 py-3 text-center font-mono text-lg font-semibold tracking-wider text-white">{{ $p['password'] }}</p>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <form class="flex w-full flex-col gap-3 sm:w-auto sm:flex-1 sm:flex-row sm:flex-wrap sm:items-end" method="GET">
            <input class="input w-full sm:max-w-xs" name="q" value="{{ request('q') }}" placeholder="{{ __('Buscar usuario o correo') }}" aria-label="{{ __('Buscar') }}">
            <select class="input w-full sm:w-auto" name="department_id" aria-label="{{ __('Departamento') }}">
                <option value="">{{ __('Todos los departamentos') }}</option>
                @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->code }} · {{ $d->name }}</option>@endforeach
            </select>
            <select class="input w-full sm:w-auto" name="estado" aria-label="{{ __('Estado') }}">
                <option value="">{{ __('Todos') }}</option>
                <option value="activos" @selected(request('estado') === 'activos')>{{ __('Activos') }}</option>
                <option value="inactivos" @selected(request('estado') === 'inactivos')>{{ __('Inactivos') }}</option>
            </select>
            <button class="btn-secondary" type="submit">{{ __('Filtrar') }}</button>
        </form>
        <a class="btn-sm" href="{{ route('admin.users.create') }}">{{ __('+ Nuevo usuario') }}</a>
    </div>

    {{-- Móvil: tarjetas --}}
    <ul class="space-y-3 sm:hidden">
        @forelse ($users as $u)
            <li><a href="{{ route('admin.users.edit', $u) }}" class="card block p-4 active:bg-slate-50">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0"><div class="truncate font-semibold">{{ $u->username }}</div><div class="muted truncate">{{ $u->email ?? __('Sin correo') }}</div></div>
                    @if ($u->active)<span class="badge badge-ok">{{ __('Activo') }}</span>@else<span class="badge badge-off">{{ __('Inactivo') }}</span>@endif
                </div>
                <div class="mt-3 flex flex-wrap gap-2">
                    <span class="chip">{{ $u->desk_label }}</span>
                    @if ($u->profile)<span class="chip">{{ $u->profile->label }}</span>@endif
                    @if ($u->isAdmin())<span class="badge badge-admin">{{ __('Admin') }}</span>@endif
                    @if ($u->hasTwoFactor())<span class="badge badge-ok">2FA</span>@else<span class="badge badge-off">{{ __('2FA pendiente') }}</span>@endif
                </div>
            </a></li>
        @empty
            <li class="card p-6 text-center text-slate-400">{{ __('No hay usuarios con esos filtros.') }}</li>
        @endforelse
    </ul>

    {{-- Escritorio: tabla --}}
    <div class="card hidden overflow-x-auto sm:block">
        <table class="table">
            <thead><tr><th>{{ __('Usuario') }}</th><th>{{ __('Etiqueta') }}</th><th>{{ __('Perfil') }}</th><th>{{ __('Doble factor') }}</th><th class="hidden lg:table-cell">{{ __('Último acceso') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                <tr>
                    <td>
                        <a class="font-semibold hover:text-brand-600" href="{{ route('admin.users.edit', $u) }}">{{ $u->username }}</a>
                        @if ($u->isAdmin())<span class="badge badge-admin ml-1">{{ __('Admin') }}</span>@endif
                        <div class="muted max-w-56 truncate">{{ $u->email ?? __('Sin correo') }}</div>
                    </td>
                    <td><span class="chip">{{ $u->desk_label }}</span></td>
                    <td>@if ($u->profile)<span class="chip">{{ $u->profile->label }}</span>@else<span class="muted">—</span>@endif</td>
                    <td>@if ($u->hasTwoFactor())<span class="badge badge-ok">{{ __('Activo') }}</span>@else<span class="badge badge-off">{{ __('Pendiente') }}</span>@endif</td>
                    <td class="hidden whitespace-nowrap text-slate-500 lg:table-cell">{{ $u->last_login_at?->format('d/m/Y H:i') ?? __('Nunca') }}</td>
                    <td>@if ($u->active)<span class="badge badge-ok">{{ __('Activo') }}</span>@else<span class="badge badge-off">{{ __('Inactivo') }}</span>@endif</td>
                    <td class="text-right"><a class="link text-sm" href="{{ route('admin.users.edit', $u) }}">{{ __('Editar') }}</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-400">{{ __('No hay usuarios con esos filtros.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
@endsection
