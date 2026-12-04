@extends('layouts.guest')
@section('title', __('Restablecer contraseña'))
@section('content')
    <h1 class="h1">{{ __('Nueva contraseña') }}</h1>
    <p class="muted mt-1 mb-6">{{ __('Mínimo 12 caracteres, con mayúsculas, minúsculas y números.') }}</p>
    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="label" for="email">{{ __('Correo electrónico') }}</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email', $email) }}" autocomplete="email" required>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password">{{ __('Nueva contraseña') }}</label>
            <input class="input" id="password" type="password" name="password" autocomplete="new-password" required minlength="12">
            @error('password')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="password_confirmation">{{ __('Repite la contraseña') }}</label>
            <input class="input" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
        </div>
        <button class="btn" type="submit">{{ __('Restablecer') }}</button>
    </form>
@endsection
