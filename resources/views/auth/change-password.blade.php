@extends('layouts.guest')
@section('title', __('Cambiar contraseña'))
@section('content')
    <h1 class="h1">{{ $forced ? __('Crea tu contraseña') : __('Cambiar contraseña') }}</h1>
    <p class="muted mt-1 mb-6">{{ $forced ? __('Es tu primer acceso: sustituye la contraseña provisional.') : '' }} {{ __('Mínimo 12 caracteres, con mayúsculas, minúsculas y números.') }}</p>
    <form method="POST" action="{{ route('password.change') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="current_password">{{ __('Contraseña actual') }}</label>
            <input class="input" id="current_password" type="password" name="current_password" autocomplete="current-password" required>
            @error('current_password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">{{ __('Nueva contraseña') }}</label>
            <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="12">
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">{{ __('Repite la nueva contraseña') }}</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn" type="submit">{{ __('Guardar') }}</button>
    </form>
@endsection
