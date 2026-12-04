<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#1c2b3a">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>@yield('title', __('Reservar')) · {{ __('Reserva de puestos') }}</title>
    @include('partials.i18n-js')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
@php
    $u = auth()->user();
    $tabs = [
        ['home', __('Reservar'), 'desk', ['home', 'booking.*']],
        ['bookings.mine', __('Mis reservas'), 'calendar', ['bookings.*', 'recurrences.*']],
        ['scan', __('Escanear'), 'scan', ['scan', 'desk.*']],
        ['account', __('Cuenta'), 'user', ['account', 'password.change']],
    ];
@endphp

{{-- Cabecera: completa en escritorio, mínima en móvil --}}
<header class="sticky top-0 z-20 border-b border-slate-200/70 bg-paper/85 backdrop-blur-md">
    <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:h-16">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            @include('partials.logo', ['class' => 'h-8 w-8'])
            <span class="font-sign text-lg font-bold tracking-tight">{{ __('Reserva de puestos') }}</span>
        </a>
        <nav class="hidden items-center gap-1 sm:flex" aria-label="{{ __('Principal') }}">
            @foreach (array_slice($tabs, 0, 2) as [$r, $txt, $ic, $act])
                <a href="{{ route($r) }}" @if (request()->routeIs(...$act)) aria-current="page" @endif
                   class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs(...$act) ? 'bg-white text-ink shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:text-ink' }}">{{ $txt }}</a>
            @endforeach
            @if ($u->isAdmin())
                <a href="{{ route('admin.index') }}" class="rounded-xl px-3.5 py-2 text-sm font-semibold {{ request()->routeIs('admin.*') ? 'bg-white text-ink shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:text-ink' }}">{{ __('Administración') }}</a>
            @endif
        </nav>
        <div class="flex items-center gap-3">
        @include('partials.lang')
        <a href="{{ route('account') }}" class="flex items-center gap-2" aria-label="{{ __('Tu cuenta') }}">
            <span class="tag">{{ $u->desk_label ?? $u->username }}</span>
        </a>
        </div>
    </div>
</header>

<main class="mx-auto max-w-6xl px-4 pt-4 pb-28 sm:pt-6 sm:pb-10">
    @include('partials.flash')
    @yield('content')
</main>

{{-- Barra inferior (móvil) --}}
<nav class="pb-safe fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur-md sm:hidden" aria-label="{{ __('Principal') }}">
    <ul class="mx-auto grid max-w-md grid-cols-4">
        @foreach ($tabs as [$r, $txt, $ic, $act])
            @php($on = request()->routeIs(...$act))
            <li><a href="{{ route($r) }}" @if ($on) aria-current="page" @endif class="flex flex-col items-center gap-1 pt-2.5 pb-1 text-[11px] font-semibold {{ $on ? 'text-brand-700' : 'text-slate-500' }}">
                <span class="flex h-8 w-12 items-center justify-center rounded-full {{ $on ? 'bg-brand-100' : '' }}">@include('partials.icon', ['name' => $ic, 'class' => 'h-[22px] w-[22px]', 'stroke' => $on ? 2.1 : 1.8])</span>{{ $txt }}</a></li>
        @endforeach
    </ul>
</nav>
</body>
</html>
