@extends('layouts.app')
@section('title', __('Mis reservas'))
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="h1">{{ __('Mis reservas') }}</h1>
        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto">
            @if ($canRecur)<a class="btn-secondary" href="{{ route('recurrences.create') }}">@include('partials.icon', ['name' => 'repeat', 'class' => 'h-4 w-4']) {{ __('Recurrente') }}</a>@endif
            <a class="btn-sm {{ $canRecur ? '' : 'col-span-2' }}" href="{{ route('home') }}">{{ __('Nueva reserva') }}</a>
        </div>
    </div>

    @if (session('skipped'))
        <div class="alert alert-warn"><p class="mb-1 font-semibold">{{ __('Días que no se han podido reservar:') }}</p>
            <ul class="list-inside list-disc">@foreach (session('skipped') as $d => $why)<li>{{ \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') }}: {{ $why }}</li>@endforeach</ul></div>
    @endif

    @if ($series->isNotEmpty())
        <h2 class="h2 mb-3">{{ __('Series recurrentes') }}</h2>
        <ul class="mb-8 space-y-2">
            @foreach ($series as $r)
                <li class="card flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <div class="font-semibold">{{ __('Puesto') }} <span class="num text-lg">{{ $r->desk->code }}</span>, {{ $r->days_label }}, {{ __('de :from a :to', ['from' => sprintf('%02d:00', $r->start_hour), 'to' => sprintf('%02d:00', $r->end_hour)]) }}</div>
                        <div class="muted">{{ __('Del :from al :to. Quedan :n reservas.', ['from' => $r->date_from->format('d/m/Y'), 'to' => $r->date_to->format('d/m/Y'), 'n' => $r->pending]) }}</div>
                    </div>
                    <form method="POST" action="{{ route('recurrences.cancel', $r) }}" data-confirm="{{ __('¿Cancelar la serie? Se anularán todas sus reservas futuras.') }}">@csrf<button class="btn-danger" type="submit">{{ __('Cancelar serie') }}</button></form>
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="h2 mb-3">{{ __('Próximas') }}</h2>
    <ul class="mb-8 space-y-2">
        @forelse ($upcoming as $b)
            @php
                $started = $b->date->isToday() && $b->start_hour <= now()->hour;
            @endphp
            <li class="card flex flex-wrap items-center justify-between gap-3 p-3.5">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $loop->first ? 'bg-ink text-white' : 'bg-brand-50 text-ink' }}">
                        <div class="text-xs {{ $loop->first ? 'text-white/70' : 'text-slate-500' }}">{{ rtrim($b->date->locale(app()->getLocale())->isoFormat('MMM'), '.') }}</div>
                        <div class="num text-3xl leading-none">{{ $b->date->format('j') }}</div>
                    </div>
                    <div>
                        <div class="font-semibold">{{ ucfirst($b->date->locale(app()->getLocale())->isoFormat('dddd')) }}, {{ __('de :from a :to', ['from' => sprintf('%02d:00', $b->start_hour), 'to' => sprintf('%02d:00', $b->end_hour)]) }}</div>
                        <div class="mt-0.5 flex items-center gap-2"><span class="text-slate-500">{{ __('Puesto') }}</span> <span class="num text-xl">{{ $b->desk->code }}</span>
                            @if ($started)<span class="badge badge-ok">{{ __('En curso') }}</span>@endif
                            @if ($b->checked_in_at)<span class="badge badge-ok">{{ __('Check-in hecho') }}</span>@endif</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('bookings.cancel', $b) }}" data-confirm="{{ $started ? __('¿Terminar la reserva ahora y liberar el puesto el resto del día?') : __('¿Cancelar esta reserva?') }}">
                    @csrf
                    <button class="btn-danger" type="submit">{{ $started ? __('Terminar ahora') : __('Cancelar') }}</button>
                </form>
            </li>
        @empty
            <li class="card p-6 text-center text-slate-500">{{ __('No tienes reservas próximas.') }} <a class="link" href="{{ route('home') }}">{{ __('Reserva un puesto') }}</a>.</li>
        @endforelse
    </ul>

    @if ($history->isNotEmpty())
        <h2 class="h2 mb-3">{{ __('Historial de los últimos 6 meses') }}</h2>
        <div class="card divide-y divide-slate-100">
            @foreach ($history as $b)
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <span><span class="font-medium">{{ $b->date->format('d/m/Y') }}</span> <span class="text-slate-500">{{ $b->hours }}</span> <span class="num ml-1">{{ $b->desk->code }}</span></span>
                    @php($st = ['confirmed' => [__('Realizada'), 'badge-ok'], 'cancelled' => [__('Cancelada'), 'badge-off'], 'released' => [__('Liberada sin check-in'), 'badge-fail']][$b->status])
                    <span class="badge {{ $st[1] }}">{{ $st[0] }}</span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
