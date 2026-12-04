@extends('admin.layout')
@section('title', __('Departamentos'))
@section('admin')
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="muted">{{ __('El código forma la etiqueta de las mesas') }} (<span class="chip">PRO-mruiz</span>). {{ __('Si lo cambias, todas las etiquetas se actualizan solas.') }}</p>
        <a class="btn-sm shrink-0" href="{{ route('admin.departments.create') }}">{{ __('+ Nuevo') }}</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>{{ __('Código') }}</th><th>{{ __('Nombre') }}</th><th>{{ __('Usuarios') }}</th><th>{{ __('Perfiles') }}</th><th>{{ __('Estado') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($departments as $d)
                <tr>
                    <td><span class="chip">{{ $d->code }}</span></td>
                    <td class="font-medium">{{ $d->name }}</td>
                    <td>{{ $d->users_count }}</td>
                    <td>{{ $d->profiles_count }}</td>
                    <td>@if ($d->active)<span class="badge badge-ok">{{ __('Activo') }}</span>@else<span class="badge badge-off">{{ __('Inactivo') }}</span>@endif</td>
                    <td class="whitespace-nowrap text-right">
                        <a class="btn-secondary" href="{{ route('admin.departments.edit', $d) }}">{{ __('Editar') }}</a>
                        @if ($d->users_count + $d->profiles_count === 0)
                            <form class="inline" method="POST" action="{{ route('admin.departments.destroy', $d) }}" data-confirm="{{ __('¿Borrar el departamento :code?', ['code' => $d->code]) }}">@csrf @method('DELETE')<button class="btn-danger" type="submit">{{ __('Borrar') }}</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
