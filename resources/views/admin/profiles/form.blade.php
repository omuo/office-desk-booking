@extends('admin.layout')
@section('title', __('Perfil'))
@section('admin')
    <form class="card max-w-3xl space-y-4 p-6" method="POST" action="{{ $profile->exists ? route('admin.profiles.update', $profile) : route('admin.profiles.store') }}">
        @csrf @if ($profile->exists) @method('PUT') @endif
        <h2 class="text-lg font-bold text-brand-900">{{ $profile->exists ? __('Editar perfil') : __('Nuevo perfil') }}</h2>
        <div>
            <label class="label" for="department_id">{{ __('Departamento') }}</label>
            <select class="input" id="department_id" name="department_id" required>
                <option value="">{{ __('Selecciona…') }}</option>
                @foreach ($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id', $profile->department_id) == $d->id)>{{ $d->code }} · {{ $d->name }}</option>@endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="code">{{ __('Código') }}</label>
                <input class="input font-mono uppercase" id="code" name="code" value="{{ old('code', $profile->code) }}" maxlength="6" required placeholder="{{ __('BBDD') }}">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="name">{{ __('Nombre') }}</label>
                <input class="input" id="name" name="name" value="{{ old('name', $profile->name) }}" required placeholder="{{ __('Programador de base de datos') }}">
            </div>
        </div>
        <fieldset>
            <legend class="label">{{ __('Color de la franja') }}</legend>
            <p class="muted mb-2">{{ __('Se pinta en el borde de sus puestos fijos, en el plano y en las etiquetas.') }}</p>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Profile::PALETTE as $hex => $nombre)
                    <label class="cursor-pointer" title="{{ __($nombre) }}">
                        <input class="peer sr-only" type="radio" name="color" value="{{ $hex }}" @checked(old('color', $profile->color_hex) === $hex)>
                        <span class="flex h-9 w-9 items-center justify-center rounded-full ring-2 ring-transparent ring-offset-2 transition peer-checked:ring-brand-900 peer-focus-visible:ring-brand-500" style="background: {{ $hex }}"><span class="sr-only">{{ __($nombre) }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>
        @if ($profile->exists)
            <label class="flex items-center gap-3"><input type="hidden" name="active" value="0"><input class="checkbox" type="checkbox" name="active" value="1" @checked(old('active', $profile->active))><span class="text-sm font-medium">{{ __('Activo') }}</span></label>
        @endif
        <fieldset class="space-y-3 border-t border-slate-100 pt-4">
            <legend class="text-base font-bold text-brand-900">{{ __('Puestos fijos del perfil') }}</legend>
            @if ($desks->isEmpty())
                <p class="muted">{{ __('Todavía no hay puestos en el plano. Créalos en') }} <a class="font-semibold text-brand-700 underline" href="{{ route('admin.plan') }}">{{ __('Plano y puestos') }}</a>.</p>
            @else
                @php($selected = collect(old('desks', $desks->where('profile_id', $profile->id)->filter(fn ($d) => $profile->exists)->pluck('id')->all()))->map(fn ($v) => (int) $v))
                <p class="muted">{{ __('Marca los puestos reservados a este perfil: solo su gente podrá reservarlos. Los que desmarques pasan a la pradera. Un puesto de otro perfil cambia de dueño si lo marcas aquí.') }}</p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-brand-700"></span>{{ __('De este perfil') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-white ring-1 ring-slate-300"></span>{{ __('Pradera') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-100 ring-1 ring-amber-300"></span>{{ __('De otro perfil') }}</span>
                    <span class="ml-auto font-semibold text-brand-900"><span data-desk-count>{{ $selected->count() }}</span> {{ __('seleccionados') }}</span>
                </div>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(4.25rem,1fr))] gap-2" data-desk-grid>
                    @foreach ($desks as $d)
                        @php($other = $d->isFixed() && $d->profile_id !== $profile->id ? $d->profile?->label : null)
                        <label class="relative cursor-pointer" title="{{ $other ? __('Ahora es de :profile', ['profile' => $other]) : ($d->isFixed() ? __('De este perfil') : __('Pradera')) }}{{ $d->active ? '' : ' · '.__('inactivo') }}">
                            <input class="peer sr-only" type="checkbox" name="desks[]" value="{{ $d->id }}" @checked($selected->contains($d->id))>
                            <span class="flex flex-col items-center rounded-xl px-1 py-2 ring-1 transition peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 peer-checked:bg-brand-700 peer-checked:text-white peer-checked:ring-brand-700 {{ $other ? 'bg-amber-50 ring-amber-300 text-amber-900' : 'bg-white ring-slate-200 text-ink hover:ring-brand-500' }} {{ $d->active ? '' : 'opacity-50' }}">
                                <span class="num text-xl leading-none">{{ $d->code }}</span>
                                <span class="mt-1 max-w-full truncate text-[10px] font-semibold opacity-80">{{ $other ?? ($d->isFixed() ? $d->profile?->label : __('Pradera')) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </fieldset>
        <div class="flex gap-3"><button class="btn-sm" type="submit">{{ __('Guardar') }}</button><a class="btn-secondary" href="{{ route('admin.profiles.index') }}">{{ __('Cancelar') }}</a></div>
    </form>
@endsection
