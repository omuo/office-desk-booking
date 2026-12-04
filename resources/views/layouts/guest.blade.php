<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1c2b3a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title') · {{ __('Reserva de puestos') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-dvh">
<main class="mx-auto flex min-h-dvh w-full max-w-md flex-col justify-center px-5 py-10">
    <div class="mb-8 flex items-center gap-3">
        @include('partials.logo', ['class' => 'h-11 w-11'])
        <span class="font-sign text-2xl font-bold tracking-tight">{{ __('Reserva de puestos') }}</span>
    </div>
    <div class="panel p-6 sm:p-8">
        @include('partials.flash')
        @yield('content')
    </div>
    @include('partials.lang', ['class' => 'mx-auto mt-6'])
    <p class="mt-3 text-center text-xs text-slate-400">{{ __('Acceso restringido. La conexión está cifrada.') }}</p>
</main>
</body>
</html>
