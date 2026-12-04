@extends('layouts.guest')
@section('title', 'Verificación')
@section('content')
    <h1 class="h1">Código de verificación</h1>
    <p class="muted mt-1 mb-6">Abre la app de autenticación y escribe el código de 6 dígitos de <strong>Reserva de puestos</strong>.</p>
    <form method="POST" action="{{ route('2fa.challenge') }}" class="space-y-4">
        @csrf
        <input class="input input-code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="000000" required autofocus aria-label="Código de 6 dígitos">
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button class="btn" type="submit">Verificar</button>
    </form>
    <details class="mt-6 rounded-lg bg-slate-50 p-4">
        <summary class="cursor-pointer text-sm font-medium text-brand-700">¿No tienes el móvil? Usa un código de recuperación</summary>
        <form method="POST" action="{{ route('2fa.challenge') }}" class="mt-4 space-y-3">
            @csrf
            <input class="input font-mono uppercase" name="recovery_code" placeholder="XXXXX-XXXXX" autocomplete="off" required aria-label="Código de recuperación">
            <button class="btn" type="submit">Usar código de recuperación</button>
        </form>
    </details>
    <form method="POST" action="{{ route('logout') }}" class="mt-4 text-center">@csrf
        <button class="btn-ghost" type="submit">Cancelar y salir</button>
    </form>
@endsection
