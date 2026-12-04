@extends('layouts.app')
@section('title', __('Reserva recurrente'))
@section('content')
    <div class="mx-auto max-w-xl">
        <h1 class="h1 mb-1">{{ __('Reserva recurrente') }}</h1>
        <p class="muted mb-5">{{ __('Reserva tu puesto fijo varios días de la semana durante un periodo. Si algún día no está disponible, se reservan los demás y te avisamos.') }}</p>
        <form method="POST" action="{{ route('recurrences.store') }}" class="card space-y-5 p-6">
            @csrf
            <div>
                <label class="label" for="desk_id">{{ __('Puesto') }}</label>
                <select class="input" id="desk_id" name="desk_id">@foreach ($desks as $d)<option value="{{ $d->id }}" @selected(old('desk_id') == $d->id)>{{ __('Puesto :code', ['code' => $d->code]) }} · {{ $d->label }}</option>@endforeach</select>
            </div>
            <fieldset>
                <legend class="label">{{ __('Días de la semana') }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach (['L' => 1, 'M' => 2, 'X' => 3, 'J' => 4, 'V' => 5, 'S' => 6, 'D' => 7] as $l => $n)
                        <label class="cursor-pointer">
                            <input class="peer sr-only" type="checkbox" name="dias[]" value="{{ $n }}" @checked(in_array($n, old('dias', [1, 2, 3, 4, 5])))>
                            <span class="flex h-11 w-11 items-center justify-center rounded-full font-semibold ring-1 ring-slate-300 peer-checked:bg-brand-700 peer-checked:text-white peer-checked:ring-brand-700 peer-focus-visible:ring-4 peer-focus-visible:ring-brand-100">{{ __($l) }}</span>
                        </label>
                    @endforeach
                </div>
                @error('dias')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="desde_fecha">{{ __('Desde el') }}</label><input class="input" type="date" id="desde_fecha" name="desde_fecha" value="{{ old('desde_fecha', now()->addDay()->toDateString()) }}" min="{{ now()->toDateString() }}" max="{{ $max }}"></div>
                <div><label class="label" for="hasta_fecha">{{ __('Hasta el') }}</label><input class="input" type="date" id="hasta_fecha" name="hasta_fecha" value="{{ old('hasta_fecha', $max) }}" min="{{ now()->toDateString() }}" max="{{ $max }}">@error('hasta_fecha')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="desde">{{ __('De') }}</label><select class="input" id="desde" name="desde">@for ($h = $open; $h < $close; $h++)<option value="{{ $h }}" @selected(old('desde', $open) == $h)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select></div>
                <div><label class="label" for="hasta">a</label><select class="input" id="hasta" name="hasta">@for ($h = $open + 1; $h <= $close; $h++)<option value="{{ $h }}" @selected(old('hasta', $close) == $h)>{{ sprintf('%02d:00', $h) }}</option>@endfor</select>@error('hasta')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
            <p class="alert alert-warn mb-0">{{ __('Los días que no vengas, cancela la reserva: si no haces check-in en la primera hora, se libera sola.') }}</p>
            <button class="btn" type="submit">{{ __('Crear reservas') }}</button>
        </form>
    </div>
@endsection
