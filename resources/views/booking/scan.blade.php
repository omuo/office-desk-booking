@extends('layouts.app')
@section('title', 'Puesto '.$desk->code)
@section('content')
    <div class="mx-auto max-w-md space-y-4">
        <div class="panel overflow-hidden text-center">
            <div class="bg-ink px-6 py-7 text-white">
                <p class="text-sm text-white/60">Puesto</p>
                <p class="num text-8xl leading-[0.85]">{{ $desk->code }}</p>
                <p class="mt-3"><span class="rounded-tag bg-white px-2.5 py-1 font-sign text-lg font-semibold text-ink">{{ $current?->user->desk_label ?? $desk->label }}</span></p>
            </div>
            <div class="p-6">
                @if ($mine)
                    @if ($mine->checked_in_at)
                        <p class="text-lg font-semibold text-free">Check-in hecho a las {{ $mine->checked_in_at->timezone(config('app.timezone'))->format('H:i') }}</p>
                        <p class="muted mt-1">Tu reserva: {{ $mine->hours }}</p>
                    @else
                        <p class="font-semibold">Tu reserva: {{ $mine->hours }}</p>
                        <p class="muted mb-4">Haz check-in antes de las <strong>{{ $deadline->format('H:i') }}</strong> o se liberará.</p>
                        <form method="POST" action="{{ route('desk.checkin', $token) }}">@csrf<button class="btn" type="submit">Hacer check-in</button></form>
                    @endif
                @elseif ($current)
                    <p class="font-semibold text-busy">Ocupado ahora</p>
                    <p class="muted">Reservado por {{ $current->user->desk_label }} de {{ $current->hours }}.</p>
                @elseif ($quick && isset($quick['reason']))
                    <p class="font-semibold text-slate-600">No disponible ahora</p>
                    <p class="muted">{{ $quick['reason'] }}</p>
                @elseif ($quick)
                    <p class="font-semibold text-free">Libre ahora</p>
                    <p class="muted mb-4">Puedes reservarlo de {{ sprintf('%02d:00 a %02d:00', $quick['start'], $quick['end']) }}, con el check-in incluido.</p>
                    <form method="POST" action="{{ route('desk.quick', $token) }}">@csrf<button class="btn" type="submit">Reservar ahora</button></form>
                @else
                    <p class="font-semibold text-slate-600">No disponible ahora</p>
                    <p class="muted">Fuera de horario, puesto fijo de otro perfil sin liberar o ya tienes otra reserva a esta hora.</p>
                @endif
            </div>
        </div>
        <a class="btn-secondary w-full" href="{{ route('home') }}">Ver el plano completo</a>
    </div>
@endsection
