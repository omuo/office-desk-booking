@extends('layouts.app')
@section('title', __('Reservar'))
@section('content')
    @php
        $q = fn ($over = []) => array_merge(['fecha' => $date->toDateString(), 'desde' => $start, 'hasta' => $end], $over);
        $mid = intdiv($open + $close, 2);
        $presets = [[__('Todo el día'), $open, $close], [__('Mañana'), $open, $mid], [__('Tarde'), $mid, $close]];
        $isPreset = collect($presets)->contains(fn ($p) => $p[1] === $start && $p[2] === $end);
        $freeCount = $counts['libre'] ?? 0;
        $total = count($desks);
        $dateLabel = ucfirst($date->locale(app()->getLocale())->isoFormat(__('dddd D [de] MMMM')));
    @endphp

    {{-- Tu puesto hoy --}}
    @if ($today)
        @php($started = $today->start_hour <= now()->hour)
        <section class="mb-5 flex items-center gap-4 overflow-hidden rounded-2xl bg-ink p-4 text-white sm:p-5">
            <div class="flex h-16 w-16 shrink-0 flex-col items-center justify-center rounded-xl bg-white text-ink">
                <span class="text-[10px] font-semibold text-slate-500">{{ __('Puesto') }}</span>
                <span class="num -mt-0.5 text-3xl leading-none">{{ $today->desk->code }}</span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">{{ __('Tu puesto hoy') }}</p>
                <p class="text-sm text-white/70">{{ __('De :from a :to', ['from' => sprintf('%02d:00', $today->start_hour), 'to' => sprintf('%02d:00', $today->end_hour)]) }}</p>
            </div>
            @if ($today->checked_in_at)
                <span class="flex items-center gap-1.5 rounded-full bg-free px-3 py-1.5 text-sm font-semibold">@include('partials.icon', ['name' => 'check', 'class' => 'h-4 w-4', 'stroke' => 2.4]) Check-in</span>
            @else
                <a href="{{ route('scan') }}" class="flex shrink-0 items-center gap-1.5 rounded-xl bg-white px-3.5 py-2.5 text-sm font-semibold text-ink">@include('partials.icon', ['name' => 'scan', 'class' => 'h-4 w-4']) {{ $started ? __('Hacer check-in') : __('Check-in') }}</a>
            @endif
        </section>
    @endif

    {{-- Día --}}
    <section aria-label="{{ __('Día') }}" class="-mx-4 mb-3">
        <div class="no-scrollbar flex snap-x gap-2 overflow-x-auto px-4 pb-1" data-day-strip>
            @foreach ($days as $d)
                @php($sel = $d['date'] === $date->toDateString())
                @if ($d['closed'])
                    <span class="flex w-14 shrink-0 snap-start flex-col items-center rounded-2xl py-2 text-slate-400" title="{{ __('Cerrado: :reason', ['reason' => $d['closed']]) }}">
                        <span class="text-xs">{{ $d['dow'] }}</span><span class="num text-xl leading-tight line-through decoration-1">{{ $d['num'] }}</span>
                    </span>
                @else
                    <a href="{{ route('home', $q(['fecha' => $d['date']])) }}" @if ($sel) aria-current="date" @endif
                       class="flex w-14 shrink-0 snap-start flex-col items-center rounded-2xl py-2 transition {{ $sel ? 'bg-ink text-white shadow-lift' : 'bg-white text-ink ring-1 ring-slate-200 hover:ring-brand-500' }}">
                        <span class="text-xs {{ $sel ? 'text-white/70' : 'text-slate-500' }}">{{ $d['dow'] }}</span><span class="num text-xl leading-tight">{{ $d['num'] }}</span>
                    </a>
                @endif
            @endforeach
            {{-- Calendario propio (resources/js/booking.js): el selector nativo de fecha no se puede abrir de forma fiable desde un botón en Safari. --}}
            <button type="button" class="flex w-20 shrink-0 flex-col items-center justify-center rounded-2xl bg-white px-2 text-center text-xs font-semibold text-brand-700 ring-1 ring-slate-200 transition hover:ring-brand-500"
                    aria-haspopup="dialog" aria-expanded="false" aria-label="{{ __('Elegir otra fecha') }}"
                    data-date-picker data-current="{{ $date->toDateString() }}" data-min="{{ $picker['min'] }}" data-max="{{ $picker['max'] }}"
                    data-workdays='@json($picker['workdays'])' data-closed='@json((object) $picker['closed'])' data-go-date="{{ route('home', $q(['fecha' => '__D__'])) }}">
                @include('partials.icon', ['name' => 'calendar', 'class' => 'mb-0.5 h-5 w-5']){{ __('Otra fecha') }}
            </button>
        </div>
    </section>

    {{-- Horas --}}
    <section aria-label="{{ __('Horario') }}" class="mb-5">
        <div class="seg" role="tablist">
            @foreach ($presets as [$txt, $s, $e])
                <a href="{{ route('home', $q(['desde' => $s, 'hasta' => $e])) }}" class="seg-item" role="tab" aria-selected="{{ $s === $start && $e === $end ? 'true' : 'false' }}">
                    {{ $txt }}<span class="hidden text-xs font-normal text-slate-500 sm:inline"> {{ sprintf('%d–%d h', $s, $e) }}</span></a>
            @endforeach
            <button type="button" class="seg-item" role="tab" aria-selected="{{ $isPreset ? 'false' : 'true' }}" data-toggle="#custom-hours">{{ __('Otras horas') }}</button>
        </div>
        <form method="GET" action="{{ route('home') }}" id="custom-hours" class="mt-3 flex items-end gap-3" data-autosubmit @if ($isPreset) hidden @endif>
            <input type="hidden" name="fecha" value="{{ $date->toDateString() }}">
            <div class="flex-1"><label class="label" for="desde">{{ __('Desde') }}</label><select class="input" id="desde" name="desde">@for ($h = $open; $h < $close; $h++)<option value="{{ $h }}" @selected($h === $start)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select></div>
            <div class="flex-1"><label class="label" for="hasta">{{ __('Hasta') }}</label><select class="input" id="hasta" name="hasta">@for ($h = $open + 1; $h <= $close; $h++)<option value="{{ $h }}" @selected($h === $end)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select></div>
            <noscript><button class="btn-sm" type="submit">{{ __('Ver') }}</button></noscript>
        </form>
    </section>

    {{-- Resumen --}}
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">{{ $dateLabel }}, {{ __('de :from a :to', ['from' => sprintf('%02d:00', $start), 'to' => sprintf('%02d:00', $end)]) }}</p>
            <p class="flex items-baseline gap-2"><span class="num text-4xl text-free" data-free-count>{{ $freeCount }}</span><span class="font-medium">{{ __('puestos libres') }} <span class="text-slate-400">{{ __('de :n', ['n' => $total]) }}</span></span></p>
        </div>
        @if ($plan && $plan->image_path && ! $closed)
            <div class="seg w-full sm:w-auto" role="tablist" aria-label="{{ __('Vista') }}">
                <button type="button" class="seg-item flex items-center justify-center gap-1.5" role="tab" data-view="plano">@include('partials.icon', ['name' => 'map', 'class' => 'h-4 w-4']) {{ __('Plano') }}</button>
                <button type="button" class="seg-item flex items-center justify-center gap-1.5" role="tab" data-view="lista">@include('partials.icon', ['name' => 'list', 'class' => 'h-4 w-4']) {{ __('Lista') }}</button>
            </div>
        @endif
    </div>

    @if ($closed)
        <div class="card p-8 text-center">
            <p class="font-semibold">{{ __('Ese día no se reserva') }}</p>
            <p class="muted mt-1">{{ ucfirst($closed) }}. {{ __('Elige otro día en la tira de fechas.') }}</p>
        </div>
    @elseif (! $plan || ! $plan->image_path)
        <div class="card p-8 text-center text-slate-500">{{ __('Todavía no hay plano de la oficina. Avisa al administrador.') }}</div>
    @else
        <form method="POST" action="{{ route('booking.hold') }}" id="hold-form">
            @csrf
            <input type="hidden" name="fecha" value="{{ $date->toDateString() }}"><input type="hidden" name="desde" value="{{ $start }}"><input type="hidden" name="hasta" value="{{ $end }}">
            <input type="hidden" name="desk_id" value="">
        </form>

        {{-- Plano --}}
        <section data-panel="plano">
            <div class="card p-1.5 sm:p-3">
                <div class="mb-1.5 flex items-center justify-end gap-2 px-1">
                    <button type="button" class="btn-secondary !px-3 !py-1.5 text-sm" data-rotate aria-pressed="false">@include('partials.icon', ['name' => 'rotate', 'class' => 'h-4 w-4']) <span>{{ __('Girar plano') }}</span></button>
                    <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-1" role="group" aria-label="{{ __('Zoom') }}">
                        <button type="button" class="rounded-md px-2.5 py-1 text-sm font-bold text-slate-600 hover:bg-white" data-zoom="-1" aria-label="{{ __('Alejar') }}">−</button>
                        <button type="button" class="rounded-md px-2.5 py-1 text-sm font-bold text-slate-600 hover:bg-white" data-zoom="1" aria-label="{{ __('Acercar') }}">+</button>
                    </div>
                </div>
                <div class="max-h-[78vh] overflow-auto overscroll-contain rounded-xl" data-plan-scroll>
                    <div id="booking-plan" class="select-none" data-desks='@json($desks)' data-refresh-url="{{ route('booking.availability', $q()) }}">
                        @include('partials.plan-svg', ['plan' => $plan])
                    </div>
                </div>
            </div>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs text-slate-600">
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border-[1.5px] border-free bg-free-50"></span>{{ __('Libre') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm bg-brand-700"></span>{{ __('Tuyo') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border-[1.5px] border-hold bg-hold-50"></span>{{ __('Alguien lo está reservando') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border-[1.5px] border-busy bg-busy-50"></span>{{ __('Ocupado') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border-[1.5px] border-slate-300 bg-slate-100"></span>{{ __('No disponible para ti') }}</li>
                <li class="flex items-center gap-1.5"><span class="flex h-3 w-3 flex-col overflow-hidden rounded-sm border border-slate-300 bg-white"><span class="h-1 bg-[#7C3AED]"></span></span>{{ __('Franja: puesto fijo de un perfil') }}</li>
                <li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border-[1.5px] border-dashed border-[#7C3AED] bg-white"></span>{{ __('Fijo liberado') }}</li>
            </ul>
        </section>

        {{-- Lista --}}
        <section data-panel="lista" hidden>
            <div class="mb-3 flex gap-2">
                <label class="relative flex-1">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">@include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4'])</span>
                    <input class="input pl-9 uppercase placeholder:normal-case" type="search" autocapitalize="characters" autocomplete="off" placeholder="{{ __('Puesto, p. ej. 3B') }}" data-list-search aria-label="{{ __('Buscar puesto por código') }}">
                </label>
                <div class="seg shrink-0" role="tablist">
                    <button type="button" class="seg-item" role="tab" aria-selected="true" data-list-filter="libre">{{ __('Libres') }}</button>
                    <button type="button" class="seg-item" role="tab" aria-selected="false" data-list-filter="todos">{{ __('Todos') }}</button>
                </div>
            </div>
            <ul class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4" data-desk-list></ul>
            <p class="card hidden p-6 text-center text-slate-500" data-list-empty>{{ __('No queda ningún puesto libre en esa franja. Prueba con menos horas: puedes reservar un puesto por la mañana y otro por la tarde.') }}</p>
        </section>

        {{-- Ficha del puesto seleccionado --}}
        <div class="fixed inset-0 z-40 bg-ink/30 opacity-0 transition-opacity" data-sheet-backdrop hidden></div>
        <aside class="sheet pb-safe fixed inset-x-0 bottom-0 z-50 rounded-t-3xl bg-white px-5 pt-3 shadow-sheet sm:inset-x-auto sm:right-6 sm:bottom-6 sm:w-96 sm:rounded-3xl sm:pb-5"
               data-sheet data-open="false" role="dialog" aria-modal="true" aria-labelledby="sheet-title" data-hours="{{ sprintf('%02d:00–%02d:00', $start, $end) }}">
            <div class="mx-auto mb-3 h-1.5 w-10 rounded-full bg-slate-200 sm:hidden"></div>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-slate-500">{{ __('Puesto') }}</p>
                    <p class="num text-6xl leading-none" id="sheet-title" data-s="code"></p>
                </div>
                <button type="button" class="btn-ghost -mr-2 h-10 w-10 px-0" data-sheet-close aria-label="{{ __('Cerrar') }}">@include('partials.icon', ['name' => 'close'])</button>
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-2"><span class="tag" data-s="label"></span><span class="badge" data-s="state"></span></div>
            <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-sm text-slate-600" data-s="note" hidden></p>
            <p class="muted mt-3" data-s="busy"></p>
            <button type="button" class="btn mt-5" data-s="cta">{{ __('Reservar') }}</button>
        </aside>
    @endif
@endsection
