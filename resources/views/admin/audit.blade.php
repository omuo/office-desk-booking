@extends('admin.layout')
@section('title', 'Auditoría')
@section('admin')
    <div class="card mb-4 p-4">
        <form class="flex flex-wrap items-end gap-3" method="GET">
            <div><label class="label" for="desde">Desde</label><input class="input" id="desde" type="date" name="desde" value="{{ $from->toDateString() }}"></div>
            <div><label class="label" for="hasta">Hasta</label><input class="input" id="hasta" type="date" name="hasta" value="{{ $to->toDateString() }}"></div>
            <div><label class="label" for="accion">Acción</label><input class="input" id="accion" name="accion" value="{{ request('accion') }}" placeholder="auth.login…"></div>
            <div><label class="label" for="usuario">Usuario</label><input class="input" id="usuario" name="usuario" value="{{ request('usuario') }}"></div>
            <div><label class="label" for="resultado">Resultado</label>
                <select class="input" id="resultado" name="resultado"><option value="">Todos</option><option value="ok" @selected(request('resultado') === 'ok')>OK</option><option value="fail" @selected(request('resultado') === 'fail')>Fallo</option></select></div>
            <button class="btn-secondary" type="submit">Filtrar</button>
            <a class="btn-sm" href="{{ route('admin.audit.export', request()->only('desde', 'hasta') + ['desde' => $from->toDateString(), 'hasta' => $to->toDateString()]) }}">Descargar CSV</a>
        </form>
        <form class="mt-3" method="POST" action="{{ route('admin.audit.verify') }}">@csrf<button class="btn-ghost" type="submit">Verificar integridad de la cadena</button></form>
    </div>
    <div class="card overflow-x-auto">
        <table class="table">
            <thead><tr><th>Fecha</th><th>Usuario</th><th>Acción</th><th>Objeto</th><th>Cambios</th><th>IP</th><th>Resultado</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap text-slate-500">{{ \Illuminate\Support\Carbon::parse($l->ts_local)->format('d/m/Y H:i:s') }}</td>
                    <td class="font-medium">{{ $l->username ?? '—' }}</td>
                    <td><span class="font-mono text-xs">{{ $l->action }}</span></td>
                    <td class="whitespace-nowrap text-slate-500">{{ $l->entity_type ? $l->entity_type.' #'.$l->entity_id : '—' }}</td>
                    <td class="max-w-sm">
                        @if ($l->old_values)<div class="truncate font-mono text-xs text-red-700" title="{{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE) }}">− {{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE) }}</div>@endif
                        @if ($l->new_values)<div class="truncate font-mono text-xs text-emerald-700" title="{{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE) }}">+ {{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE) }}</div>@endif
                    </td>
                    <td class="whitespace-nowrap font-mono text-xs text-slate-500">{{ $l->ip ?? '—' }}</td>
                    <td>@if ($l->result === 'ok')<span class="badge badge-ok">OK</span>@else<span class="badge badge-fail">Fallo</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-slate-400">Sin registros en ese periodo.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
