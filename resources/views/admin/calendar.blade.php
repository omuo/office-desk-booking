@extends('admin.layout')
@section('title', __('Calendario'))
@section('admin')
    <div class="grid gap-5 lg:grid-cols-[1fr_360px]">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-bold text-brand-900">{{ __('Días sin oficina') }}</h2>
                <p class="muted">{{ __('Festivos y cierres de este año en adelante. Además, solo se reservan los días laborables de') }} <a class="link" href="{{ route('admin.settings') }}">{{ __('Parámetros') }}</a>.</p>
            </div>
            <ul class="divide-y divide-slate-100">
                @forelse ($days as $d)
                    <li class="flex items-center justify-between gap-3 px-5 py-3 {{ $d->date->isPast() && ! $d->date->isToday() ? 'opacity-50' : '' }}">
                        <div class="flex items-center gap-4">
                            <div class="w-12 rounded-lg bg-brand-50 py-1 text-center">
                                <div class="text-[10px] font-semibold uppercase text-brand-600">{{ $d->date->locale(app()->getLocale())->isoFormat('MMM') }}</div>
                                <div class="text-lg font-bold leading-none text-brand-900">{{ $d->date->format('j') }}</div>
                            </div>
                            <div><div class="font-medium">{{ $d->name }}</div><div class="muted">{{ ucfirst($d->date->locale(app()->getLocale())->isoFormat(__('dddd D [de] MMMM [de] YYYY'))) }}</div></div>
                        </div>
                        <form method="POST" action="{{ route('admin.calendar.destroy', $d) }}" data-confirm="{{ __('¿Quitar :name del calendario?', ['name' => $d->name]) }}">@csrf @method('DELETE')<button class="btn-ghost text-red-700" type="submit">{{ __('Quitar') }}</button></form>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-slate-400">{{ __('Todavía no hay festivos ni cierres.') }}</li>
                @endforelse
            </ul>
        </section>
        <form class="card h-fit space-y-4 p-5" method="POST" action="{{ route('admin.calendar.store') }}">
            @csrf
            <h2 class="font-bold text-brand-900">{{ __('Añadir festivo o cierre') }}</h2>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label" for="desde">{{ __('Día') }}</label><input class="input" type="date" id="desde" name="desde" value="{{ old('desde') }}" required></div>
                <div><label class="label" for="hasta">{{ __('Hasta') }} <span class="font-normal text-slate-400">{{ __('(opcional)') }}</span></label><input class="input" type="date" id="hasta" name="hasta" value="{{ old('hasta') }}"></div>
            </div>
            <div><label class="label" for="name">{{ __('Motivo') }}</label><input class="input" id="name" name="name" value="{{ old('name') }}" placeholder="{{ __('Navidad, Fiesta local…') }}" maxlength="100" required></div>
            <p class="alert alert-warn mb-0">{{ __('Si ya hay reservas esos días, se cancelan y se avisa por correo a sus usuarios.') }}</p>
            <button class="btn-sm w-full" type="submit">{{ __('Añadir') }}</button>
        </form>
    </div>
@endsection
