@extends('admin.layout')
@section('title', 'Perfiles')
@section('admin')
    <div class="mb-4 flex items-center justify-between gap-3">
        <p class="muted">Un perfil agrupa a las personas que comparten puestos fijos (<span class="chip">PRO-BBDD</span>). Un usuario tiene como máximo un perfil. Los puestos que no son de ningún perfil forman la pradera.</p>
        <a class="btn-sm shrink-0" href="{{ route('admin.profiles.create') }}">+ Nuevo</a>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Etiqueta</th><th>Nombre</th><th>Departamento</th><th>Usuarios</th><th>Puestos fijos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @forelse ($profiles as $p)
                <tr>
                    <td><span class="chip inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $p->color_hex }}"></span>{{ $p->label }}</span></td>
                    <td class="font-medium">{{ $p->name }}</td>
                    <td>{{ $p->department->name }}</td>
                    <td>{{ $p->users_count }}</td>
                    <td class="max-w-[16rem]">@if ($p->desks->isEmpty())<span class="text-slate-400">Ninguno</span>@else<span class="font-mono text-sm">{{ $p->desks->sortBy('number')->map->code->join(', ') }}</span>@endif</td>
                    <td>@if ($p->active)<span class="badge badge-ok">Activo</span>@else<span class="badge badge-off">Inactivo</span>@endif</td>
                    <td class="whitespace-nowrap text-right">
                        <a class="btn-secondary" href="{{ route('admin.profiles.edit', $p) }}">Editar</a>
                        @if ($p->users_count === 0 && $p->desks->isEmpty())
                            <form class="inline" method="POST" action="{{ route('admin.profiles.destroy', $p) }}" data-confirm="¿Borrar el perfil {{ $p->label }}?">@csrf @method('DELETE')<button class="btn-danger" type="submit">Borrar</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-400">Todavía no hay perfiles.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
