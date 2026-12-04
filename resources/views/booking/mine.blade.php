@extends('layouts.app')
@section('title', 'Mis reservas')
@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="h1">Mis reservas</h1>
        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto">
            @if ($canRecur)<a class="btn-secondary" href="{{ route('recurrences.create') }}">@include('partials.icon', ['name' => 'repeat', 'class' => 'h-4 w-4']) Recurrente</a>@endif
            <a class="btn-sm {{ $canRecur ? '' : 'col-span-2' }}" href="{{ route('home') }}">Nueva reserva</a>
        </div>
    </div>

    @if (session('skipped'))
        <div class="alert alert-warn"><p class="mb-1 font-semibold">Días que no se han podido reservar:</p>
            <ul class="list-inside list-disc">@foreach (session('skipped') as $d => $why)<li>{{ \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') }}: {{ $why }}</li>@endforeach</ul></div>
    @endif

    @if ($series->isNotEmpty())
        <h2 class="h2 mb-3">Series recurrentes</h2>
        <ul class="mb-8 space-y-2">
            @foreach ($series as $r)
                <li class="card flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <div class="font-semibold">Puesto <span class="num text-lg">{{ $r->desk->code }}</span>, {{ $r->days_label }}, de {{ sprintf('%02d:00 a %02d:00', $r->start_hour, $r->end_hour) }}</div>
                        <div class="muted">Del {{ $r->date_from->format('d/m/Y') }} al {{ $r->date_to->format('d/m/Y') }}. Quedan {{ $r->pending }} reservas.</div>
                    </div>
                    <form method="POST" action="{{ route('recurrences.cancel', $r) }}" data-confirm="¿Cancelar la serie? Se anularán todas sus reservas futuras.">@csrf<button class="btn-danger" type="submit">Cancelar serie</button></form>
                </li>
            @endforeach
        </ul>
    @endif

    <h2 class="h2 mb-3">Próximas</h2>
    <ul class="mb-8 space-y-2">
        @forelse ($upcoming as $b)
            @php
                $started = $b->date->isToday() && $b->start_hour <= now()->hour;
            @endphp
            <li class="card flex flex-wrap items-center justify-between gap-3 p-3.5">
                <div class="flex items-center gap-4">
                    <div class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-xl {{ $loop->first ? 'bg-ink text-white' : 'bg-brand-50 text-ink' }}">
                        <div class="text-xs {{ $loop->first ? 'text-white/70' : 'text-slate-500' }}">{{ rtrim($b->date->locale('es')->isoFormat('MMM'), '.') }}</div>
                        <div class="num text-3xl leading-none">{{ $b->date->format('j') }}</div>
                    </div>
                    <div>
                        <div class="font-semibold">{{ ucfirst($b->date->locale('es')->isoFormat('dddd')) }}, de {{ sprintf('%02d:00 a %02d:00', $b->start_hour, $b->end_hour) }}</div>
                        <div class="mt-0.5 flex items-center gap-2"><span class="text-slate-500">Puesto</span> <span class="num text-xl">{{ $b->desk->code }}</span>
                            @if ($started)<span class="badge badge-ok">En curso</span>@endif
                            @if ($b->checked_in_at)<span class="badge badge-ok">Check-in hecho</span>@endif</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('bookings.cancel', $b) }}" data-confirm="{{ $started ? '¿Terminar la reserva ahora y liberar el puesto el resto del día?' : '¿Cancelar esta reserva?' }}">
                    @csrf
                    <button class="btn-danger" type="submit">{{ $started ? 'Terminar ahora' : 'Cancelar' }}</button>
                </form>
            </li>
        @empty
            <li class="card p-6 text-center text-slate-500">No tienes reservas próximas. <a class="link" href="{{ route('home') }}">Reserva un puesto</a>.</li>
        @endforelse
    </ul>

    @if ($history->isNotEmpty())
        <h2 class="h2 mb-3">Historial de los últimos 6 meses</h2>
        <div class="card divide-y divide-slate-100">
            @foreach ($history as $b)
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <span><span class="font-medium">{{ $b->date->format('d/m/Y') }}</span> <span class="text-slate-500">{{ $b->hours }}</span> <span class="num ml-1">{{ $b->desk->code }}</span></span>
                    @php($st = ['confirmed' => ['Realizada', 'badge-ok'], 'cancelled' => ['Cancelada', 'badge-off'], 'released' => ['Liberada sin check-in', 'badge-fail']][$b->status])
                    <span class="badge {{ $st[1] }}">{{ $st[0] }}</span>
                </div>
            @endforeach
        </div>
    @endif
@endsection
