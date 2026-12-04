@extends('layouts.guest')
@section('title', 'Recuperar contraseña')
@section('content')
    <h1 class="h1">Recuperar contraseña</h1>
    <p class="muted mt-1 mb-6">Te enviaremos un enlace al correo de tu cuenta. Si tu cuenta no tiene correo, pide al administrador que te restablezca la contraseña.</p>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label class="label" for="email">Correo electrónico</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            @error('email')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn" type="submit">Enviar enlace</button>
    </form>
    <p class="mt-5 text-center text-sm"><a class="link" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
@endsection
