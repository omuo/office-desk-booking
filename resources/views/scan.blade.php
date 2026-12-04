@extends('layouts.app')
@section('title', __('Escanear'))
@section('content')
    <div class="mx-auto max-w-md">
        <h1 class="h1 mb-1">{{ __('Escanea la mesa') }}</h1>
        <p class="muted mb-4">{{ __('Apunta al código QR de la pegatina del puesto para hacer check-in o reservarlo al momento.') }}</p>
        <div class="relative aspect-square overflow-hidden rounded-3xl bg-ink" data-scanner>
            <video class="h-full w-full object-cover" playsinline muted></video>
            <div class="pointer-events-none absolute inset-10 rounded-2xl ring-2 ring-white/80"></div>
            <p class="absolute inset-x-0 bottom-4 text-center text-sm font-medium text-white/90" data-scan-status>{{ __('Activando la cámara…') }}</p>
        </div>
        <div class="card mt-4 p-4 text-sm text-slate-600" data-scan-fallback hidden>
            <p class="font-semibold text-ink">{{ __('No se puede usar la cámara aquí') }}</p>
            <p class="mt-1">{{ __('Abre la cámara del móvil y apunta al QR de la mesa: te llevará directamente al puesto. La cámara integrada necesita conexión segura (https) y permiso del navegador.') }}</p>
        </div>
    </div>
@endsection
