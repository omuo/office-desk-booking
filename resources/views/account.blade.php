@extends('layouts.app')
@section('title', __('Cuenta'))
@section('content')
    @php($u = auth()->user())
    <div class="mx-auto max-w-lg space-y-5">
        <section class="panel overflow-hidden">
            <div class="flex items-center gap-4 p-5">
                <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-700">@include('partials.icon', ['name' => 'user', 'class' => 'h-7 w-7'])</span>
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ $u->username }}</p>
                    <p class="muted truncate">{{ $u->email ?? __('Sin correo: no recibes avisos por email') }}</p>
                </div>
            </div>
            <dl class="grid grid-cols-2 border-t border-slate-100 text-sm">
                <div class="border-r border-slate-100 p-4"><dt class="muted">{{ __('Departamento') }}</dt><dd class="mt-0.5 font-medium">{{ $u->department?->name ?? __('Sin departamento') }}</dd></div>
                <div class="p-4"><dt class="muted">{{ __('Perfil') }}</dt><dd class="mt-0.5 font-medium">{{ $u->profile?->name ?? __('Sin perfil') }}</dd></div>
                <div class="col-span-2 border-t border-slate-100 p-4">
                    <dt class="muted">{{ __('Así apareces en las mesas que reservas') }}</dt>
                    <dd class="mt-1.5"><span class="tag text-base">{{ $u->desk_label }}</span></dd>
                </div>
            </dl>
        </section>

        <nav class="card divide-y divide-slate-100 overflow-hidden" aria-label="{{ __('Cuenta') }}">
            @if ($u->isAdmin())
                <a class="flex items-center gap-3 px-5 py-4 font-medium hover:bg-slate-50" href="{{ route('admin.index') }}">@include('partials.icon', ['name' => 'cog', 'class' => 'h-5 w-5 text-slate-500'])<span class="flex-1">{{ __('Administración') }}</span>@include('partials.icon', ['name' => 'chev-r', 'class' => 'h-4 w-4 text-slate-400'])</a>
            @endif
            <a class="flex items-center gap-3 px-5 py-4 font-medium hover:bg-slate-50" href="{{ route('bookings.mine') }}">@include('partials.icon', ['name' => 'calendar', 'class' => 'h-5 w-5 text-slate-500'])<span class="flex-1">{{ __('Mis reservas') }}</span>@include('partials.icon', ['name' => 'chev-r', 'class' => 'h-4 w-4 text-slate-400'])</a>
            <a class="flex items-center gap-3 px-5 py-4 font-medium hover:bg-slate-50" href="{{ route('password.change') }}">@include('partials.icon', ['name' => 'key', 'class' => 'h-5 w-5 text-slate-500'])<span class="flex-1">{{ __('Cambiar contraseña') }}</span>@include('partials.icon', ['name' => 'chev-r', 'class' => 'h-4 w-4 text-slate-400'])</a>
        </nav>

        <p class="muted px-1">{{ __('Doble factor activo con app de autenticación. Si cambias de móvil, pide al administrador que lo restablezca.') }}</p>

        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="btn-danger w-full min-h-12" type="submit">@include('partials.icon', ['name' => 'logout']) {{ __('Cerrar sesión') }}</button>
        </form>
    </div>
@endsection
