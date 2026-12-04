@extends('admin.layout')
@section('title', __('Departamento'))
@section('admin')
    <form class="card max-w-xl space-y-4 p-6" method="POST" action="{{ $department->exists ? route('admin.departments.update', $department) : route('admin.departments.store') }}">
        @csrf @if ($department->exists) @method('PUT') @endif
        <h2 class="text-lg font-bold text-brand-900">{{ $department->exists ? __('Editar departamento') : __('Nuevo departamento') }}</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="label" for="code">{{ __('Código') }}</label>
                <input class="input font-mono uppercase" id="code" name="code" value="{{ old('code', $department->code) }}" maxlength="6" required placeholder="PRO">
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="name">{{ __('Nombre') }}</label>
                <input class="input" id="name" name="name" value="{{ old('name', $department->name) }}" required>
            </div>
        </div>
        @if ($department->exists)
            <label class="flex items-center gap-3"><input type="hidden" name="active" value="0"><input class="checkbox" type="checkbox" name="active" value="1" @checked(old('active', $department->active))><span class="text-sm font-medium">{{ __('Activo') }}</span></label>
        @endif
        <div class="flex gap-3"><button class="btn-sm" type="submit">{{ __('Guardar') }}</button><a class="btn-secondary" href="{{ route('admin.departments.index') }}">{{ __('Cancelar') }}</a></div>
    </form>
@endsection
