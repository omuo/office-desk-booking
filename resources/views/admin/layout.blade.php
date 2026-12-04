@extends('layouts.app')
@section('content')
    @php
        $tabs = [
            'admin.users' => __('Usuarios'), 'admin.departments' => __('Departamentos'), 'admin.profiles' => __('Perfiles'), 'admin.plan' => __('Plano y puestos'),
            'admin.calendar' => __('Calendario'), 'admin.settings' => __('Parámetros'), 'admin.audit' => __('Auditoría'),
        ];
    @endphp
    <div class="mb-5 flex items-center justify-between">
        <h1 class="h1">{{ __('Administración') }}</h1>
    </div>
    <nav class="-mx-4 mb-6 overflow-x-auto px-4">
        <ul class="flex w-max gap-1 rounded-xl bg-slate-200/60 p-1">
            @foreach ($tabs as $route => $label)
                @php($active = request()->routeIs($route.'*'))
                <li><a href="{{ route(in_array($route, ['admin.settings', 'admin.audit', 'admin.plan', 'admin.calendar']) ? $route : $route.'.index') }}"
                       class="block whitespace-nowrap rounded-lg px-4 py-2 text-sm font-semibold {{ $active ? 'bg-white text-brand-700 shadow-sm' : 'text-slate-600 hover:text-brand-700' }}">{{ $label }}</a></li>
            @endforeach
        </ul>
    </nav>
    @if ($errors->any())
        <div class="alert alert-err"><ul class="list-inside list-disc">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @yield('admin')
@endsection
