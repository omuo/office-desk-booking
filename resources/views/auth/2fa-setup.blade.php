@extends('layouts.guest')
@section('title', __('Activar doble factor'))
@section('content')
    <h1 class="h1">{{ __('Activa el doble factor') }}</h1>
    <p class="muted mt-1 mb-5">{{ __('Es obligatorio. Solo tienes que hacerlo una vez.') }}</p>
    <ol class="mb-5 space-y-2 text-sm text-slate-700">
        <li><span class="font-semibold text-brand-700">1.</span> {{ __('Instala') }} <strong>{{ __('Microsoft Authenticator') }}</strong> o <strong>{{ __('Google Authenticator') }}</strong> {{ __('en el móvil.') }}</li>
        <li><span class="font-semibold text-brand-700">2.</span> {{ __('En la app, pulsa') }} <strong>+</strong> {{ __('y escanea este código:') }}</li>
    </ol>
    <div class="mx-auto mb-3 w-fit rounded-xl bg-white p-3 ring-1 ring-slate-200">{!! $qr !!}</div>
    <details class="mb-5 text-center">
        <summary class="cursor-pointer text-sm text-brand-700">{{ __('¿No puedes escanear? Introduce la clave a mano') }}</summary>
        <p class="mt-2 select-all break-all font-mono text-sm font-semibold tracking-wider text-slate-800">{{ $secret }}</p>
    </details>
    <form method="POST" action="{{ route('2fa.setup') }}" class="space-y-4">
        @csrf
        <label class="label" for="code"><span class="font-semibold text-brand-700">3.</span> {{ __('Escribe el código que muestra la app') }}</label>
        <input class="input input-code" id="code" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code" placeholder="000000" required>
        @error('code')<p class="error">{{ $message }}</p>@enderror
        <button class="btn" type="submit">{{ __('Activar') }}</button>
    </form>
@endsection
