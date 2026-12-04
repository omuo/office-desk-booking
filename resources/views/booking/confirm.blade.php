@extends('layouts.app')
@section('title', __('Confirmar reserva'))
@section('content')
    @php($total = (int) \App\Models\Setting::get('prereserva_minutos') * 60)
    <div class="mx-auto max-w-md">
        <a href="{{ route('home', ['fecha' => $hold->date->toDateString(), 'desde' => $hold->start_hour, 'hasta' => $hold->end_hour]) }}" class="btn-ghost -ml-3 mb-2">@include('partials.icon', ['name' => 'chev-l', 'class' => 'h-4 w-4']) {{ __('Volver al plano') }}</a>
        <h1 class="h1 mb-4">{{ __('Confirma tu reserva') }}</h1>

        {{-- Tarjeta de puesto: la pegatina de la mesa --}}
        <section class="panel overflow-hidden">
            <div class="flex items-end justify-between gap-4 bg-ink p-5 text-white">
                <div>
                    <p class="text-sm text-white/60">{{ __('Puesto') }}</p>
                    <p class="num text-7xl leading-[0.85]">{{ $hold->desk->code }}</p>
                </div>
                <span class="rounded-tag bg-white px-2.5 py-1 font-sign text-lg font-semibold text-ink">{{ auth()->user()->desk_label }}</span>
            </div>
            <dl class="divide-y divide-slate-100 px-5">
                <div class="flex justify-between gap-4 py-3.5"><dt class="text-slate-500">{{ __('Día') }}</dt><dd class="text-right font-semibold">{{ ucfirst($hold->date->locale(app()->getLocale())->isoFormat(__('dddd D [de] MMMM'))) }}</dd></div>
                <div class="flex justify-between gap-4 py-3.5"><dt class="text-slate-500">{{ __('Horario') }}</dt><dd class="font-semibold">{{ __(':from a :to', ['from' => sprintf('%02d:00', $hold->start_hour), 'to' => sprintf('%02d:00', $hold->end_hour)]) }}</dd></div>
                <div class="flex justify-between gap-4 py-3.5"><dt class="text-slate-500">{{ __('Tipo') }}</dt><dd class="font-semibold">{{ $hold->desk->isFixed() ? __('Fijo de :profile', ['profile' => $hold->desk->label]).($hold->desk->profile_id !== auth()->user()->profile_id ? __(' (liberado, pradera llena)') : '') : __('Pradera') }}</dd></div>
            </dl>
        </section>

        <div class="mt-4 rounded-xl bg-hold-50 p-3.5 text-sm text-[#8a560b]" data-countdown-box>
            <div class="flex items-center justify-between"><span>{{ __('Apartado para ti durante') }}</span><strong class="num text-lg" data-countdown="{{ max(0, $seconds) }}">{{ intdiv(max(0, $seconds), 60) }}:{{ sprintf('%02d', max(0, $seconds) % 60) }}</strong></div>
            <div class="mt-2 h-1 overflow-hidden rounded-full bg-hold/25"><div class="h-full rounded-full bg-hold transition-[width] duration-1000 ease-linear" style="width: {{ $total ? max(0, $seconds) / $total * 100 : 100 }}%" data-countdown-bar></div></div>
        </div>

        <form method="POST" action="{{ route('booking.confirm', $hold->token) }}" class="mt-5">@csrf<button class="btn" type="submit">{{ __('Confirmar reserva') }}</button></form>
        <form method="POST" action="{{ route('booking.hold.cancel', $hold->token) }}" class="mt-2 text-center">@csrf<button class="btn-ghost w-full" type="submit">{{ __('Elegir otro puesto') }}</button></form>
        <p class="muted mt-4 text-center">{{ __('Recibirás un correo con la reserva para tu calendario. Al llegar, escanea el QR de la mesa.') }}</p>
    </div>
@endsection
