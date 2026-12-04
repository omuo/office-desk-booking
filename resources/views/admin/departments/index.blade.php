@extends('admin.layout')
@section('title', 'Departamentos')
@section('admin')
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="muted">El código forma la etiqueta de las mesas (<span class="chip">PRO-mruiz</span>). Si lo cambias, todas las etiquetas se actualizan solas.</p>
        <a class="btn-sm shrink-0" href="{{ route('admin.departments.create') }}">+ Nuevo</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Código</th><th>Nombre</th><th>Usuarios</th><th>Perfiles</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach ($departments as $d)
                <tr>
                    <td><span class="chip">{{ $d->code }}</span></td>
                    <td class="font-medium">{{ $d->name }}</td>
                    <td>{{ $d->users_count }}</td>
                    <td>{{ $d->profiles_count }}</td>
                    <td>@if ($d->active)<span class="badge badge-ok">Activo</span>@else<span class="badge badge-off">Inactivo</span>@endif</td>
                    <td class="whitespace-nowrap text-right">
                        <a class="btn-secondary" href="{{ route('admin.departments.edit', $d) }}">Editar</a>
                        @if ($d->users_count + $d->profiles_count === 0)
                            <form class="inline" method="POST" action="{{ route('admin.departments.destroy', $d) }}" data-confirm="¿Borrar el departamento {{ $d->code }}?">@csrf @method('DELETE')<button class="btn-danger" type="submit">Borrar</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endsection
