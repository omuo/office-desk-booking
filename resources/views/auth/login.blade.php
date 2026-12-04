@extends('layouts.guest')
@section('title', __('Iniciar sesión'))
@section('content')
    <h1 class="h1">{{ __('Iniciar sesión') }}</h1>
    <p class="muted mt-1 mb-6">{{ __('Usa tu usuario de la empresa.') }}</p>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="username">{{ __('Usuario') }}</label>
            <input class="input" id="username" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
            @error('username')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">{{ __('Contraseña') }}</label>
            <input class="input" id="password" type="password" name="password" autocomplete="current-password" required>
        </div>
        <button class="btn" type="submit">{{ __('Entrar') }}</button>
    </form>
    <p class="mt-5 text-center text-sm"><a class="link" href="{{ route('password.request') }}">{{ __('¿Has olvidado la contraseña?') }}</a></p>
@endsection
