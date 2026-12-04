@extends('layouts.app')
@section('title', __('Puesto :code', ['code' => $desk->code]))
@section('content')
    <div class="mx-auto max-w-md space-y-4">
        <div class="panel overflow-hidden text-center">
            <div class="bg-ink px-6 py-7 text-white">
                <p class="text-sm text-white/60">{{ __('Puesto') }}</p>
                <p class="num text-8xl leading-[0.85]">{{ $desk->code }}</p>
                <p class="mt-3"><span class="rounded-tag bg-white px-2.5 py-1 font-sign text-lg font-semibold text-ink">{{ $current?->user->desk_label ?? $desk->label }}</span></p>
            </div>
            <div class="p-6">
                @if ($mine)
                    @if ($mine->checked_in_at)
                        <p class="text-lg font-semibold text-free">{{ __('Check-in hecho a las :time', ['time' => $mine->checked_in_at->timezone(config('app.timezone'))->format('H:i')]) }}</p>
                        <p class="muted mt-1">Tu reserva: {{ $mine->hours }}</p>
                    @else
                        <p class="font-semibold">Tu reserva: {{ $mine->hours }}</p>
                        <p class="muted mb-4">{{ __('Haz check-in antes de las') }} <strong>{{ $deadline->format('H:i') }}</strong> {{ __('o se liberará.') }}</p>
                        <form method="POST" action="{{ route('desk.checkin', $token) }}">@csrf<button class="btn" type="submit">{{ __('Hacer check-in') }}</button></form>
                    @endif
                @elseif ($current)
                    <p class="font-semibold text-busy">{{ __('Ocupado ahora') }}</p>
                    <p class="muted">{{ __('Reservado por :user de :hours.', ['user' => $current->user->desk_label, 'hours' => $current->hours]) }}</p>
                @elseif ($quick && isset($quick['reason']))
                    <p class="font-semibold text-slate-600">{{ __('No disponible ahora') }}</p>
                    <p class="muted">{{ $quick['reason'] }}</p>
                @elseif ($quick)
                    <p class="font-semibold text-free">{{ __('Libre ahora') }}</p>
                    <p class="muted mb-4">{{ __('Puedes reservarlo de :from a :to, con el check-in incluido.', ['from' => sprintf('%02d:00', $quick['start']), 'to' => sprintf('%02d:00', $quick['end'])]) }}</p>
                    <form method="POST" action="{{ route('desk.quick', $token) }}">@csrf<button class="btn" type="submit">{{ __('Reservar ahora') }}</button></form>
                @else
                    <p class="font-semibold text-slate-600">{{ __('No disponible ahora') }}</p>
                    <p class="muted">{{ __('Fuera de horario, puesto fijo de otro perfil sin liberar o ya tienes otra reserva a esta hora.') }}</p>
                @endif
            </div>
        </div>
        <a class="btn-secondary w-full" href="{{ route('home') }}">{{ __('Ver el plano completo') }}</a>
    </div>
@endsection
