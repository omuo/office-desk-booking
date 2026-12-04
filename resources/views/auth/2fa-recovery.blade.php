@extends('layouts.guest')
@section('title', __('Códigos de recuperación'))
@section('content')
    <div class="alert alert-ok">{{ __('Doble factor activado correctamente.') }}</div>
    <h1 class="h1">{{ __('Guarda tus códigos de recuperación') }}</h1>
    <p class="muted mt-1 mb-5">{{ __('Si pierdes el móvil, cada código te permite entrar') }} <strong>{{ __('una sola vez') }}</strong>{{ __('. Guárdalos en un lugar seguro, por ejemplo en tu gestor de contraseñas.') }} <strong>{{ __('No se volverán a mostrar.') }}</strong></p>
    <ul class="mb-6 grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-4 font-mono text-sm font-semibold text-slate-800 select-all">
        @foreach ($codes as $c)<li class="rounded bg-white px-2 py-1.5 text-center ring-1 ring-slate-200">{{ $c }}</li>@endforeach
    </ul>
    <a class="btn" href="{{ route('home') }}">{{ __('Los he guardado, continuar') }}</a>
@endsection
