@extends('admin.layout')
@section('title', __('Plano y puestos'))
@section('admin')
    @php
        $total = $plan->desks->count();
        $fijos = $plan->desks->where('type', 'fijo')->count();
        $inactivos = $plan->desks->where('active', false)->count();
    @endphp
    <div class="grid gap-5 lg:grid-cols-[1fr_320px]">
        <section class="card p-3 sm:p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <div class="flex gap-1 rounded-lg bg-slate-100 p-1" role="group" aria-label="{{ __('Modo') }}">
                    <button type="button" class="rounded-md px-3 py-1.5 text-sm font-semibold" data-mode="move">{{ __('Mover / seleccionar') }}</button>
                    <button type="button" class="rounded-md px-3 py-1.5 text-sm font-semibold" data-mode="add">{{ __('+ Añadir puesto') }}</button>
                </div>
                <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-1" role="group" aria-label="{{ __('Zoom') }}">
                    <button type="button" class="rounded-md px-2.5 py-1.5 text-sm font-bold text-slate-600 hover:bg-white" data-zoom="-1" aria-label="{{ __('Alejar') }}">−</button>
                    <span class="w-12 text-center text-xs font-semibold text-slate-600" data-zoom-label>100%</span>
                    <button type="button" class="rounded-md px-2.5 py-1.5 text-sm font-bold text-slate-600 hover:bg-white" data-zoom="1" aria-label="{{ __('Acercar') }}">+</button>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="flex h-3 w-3 flex-col overflow-hidden rounded-sm border border-slate-400 bg-white"><span class="h-1 bg-[#7C3AED]"></span></span>{{ __('Fijo (franja del perfil)') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-teal-600 bg-teal-50"></span>{{ __('Pradera') }}</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded-sm border border-dashed border-slate-400 bg-slate-100"></span>{{ __('Inactivo') }}</span>
                </div>
            </div>
            <p class="muted mb-3" data-mode-help></p>
            @if ($plan->image_path)
                <div class="max-h-[75vh] overflow-auto rounded-xl ring-1 ring-slate-200" data-plan-scroll>
                <div id="plan-editor" class="touch-none select-none"
                     data-desks='@json($desksJson)' data-store-url="{{ route('admin.desks.store') }}"
                     data-base-url="{{ url('admin/plano/puestos') }}" data-selected="{{ request('puesto') }}">
                    @include('partials.plan-svg', ['plan' => $plan])
                </div>
                </div>
            @else
                <div class="rounded-xl border-2 border-dashed border-slate-300 p-10 text-center text-slate-500">{{ __('Sube el fondo del plano (panel de la derecha) para empezar a colocar puestos.') }}</div>
            @endif
        </section>

        <aside class="space-y-4">
            <div class="card grid grid-cols-3 divide-x divide-slate-100 text-center">
                <div class="p-3"><div class="text-2xl font-bold text-brand-900">{{ $total }}</div><div class="muted">{{ __('Puestos') }}</div></div>
                <div class="p-3"><div class="text-2xl font-bold text-brand-600">{{ $fijos }}</div><div class="muted">{{ __('Fijos') }}</div></div>
                <div class="p-3"><div class="text-2xl font-bold text-slate-400">{{ $inactivos }}</div><div class="muted">{{ __('Inactivos') }}</div></div>
            </div>

            <div class="card p-5" id="desk-panel" hidden>
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-brand-900">{{ __('Puesto') }} <span class="font-mono" data-f="code"></span></h2>
                    <span class="chip" data-f="label"></span>
                </div>
                <form method="POST" id="desk-form" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label" for="d-code">{{ __('Código') }}</label><input class="input font-sign text-lg font-semibold uppercase" id="d-code" name="code" maxlength="8" required placeholder="3B" autocapitalize="characters"></div>
                        <div><label class="label" for="d-type">{{ __('Tipo') }}</label>
                            <select class="input" id="d-type" name="type"><option value="pradera">{{ __('Pradera') }}</option><option value="fijo">{{ __('Fijo') }}</option></select></div>
                    </div>
                    <div data-profile-field>
                        <label class="label" for="d-profile">{{ __('Perfil') }}</label>
                        <select class="input" id="d-profile" name="profile_id">
                            <option value="">{{ __('Selecciona…') }}</option>
                            @foreach ($profiles as $p)<option value="{{ $p->id }}">{{ $p->label }} · {{ $p->name }}</option>@endforeach
                        </select>
                    </div>
                    <div><label class="label" for="d-name">{{ __('Nombre lógico') }} <span class="font-normal text-slate-400">{{ __('(opcional)') }}</span></label>
                        <input class="input font-mono uppercase" id="d-name" name="name" maxlength="30" placeholder="{{ __('Por defecto: perfil del fijo o Pradera') }}"></div>
                    <label class="flex items-center gap-3"><input type="hidden" name="active" value="0"><input class="checkbox" id="d-active" type="checkbox" name="active" value="1"><span class="text-sm font-medium">{{ __('Activo (reservable)') }}</span></label>
                    <button class="btn-sm w-full" type="submit">{{ __('Guardar puesto') }}</button>
                </form>
                <div class="mt-2 grid grid-cols-2 gap-2">
                    <a class="btn-secondary" id="desk-scan" href="#" target="_blank" rel="noopener">{{ __('Ver página QR') }}</a>
                    <form method="POST" id="desk-qr" data-confirm="{{ __('¿Generar un QR nuevo? La etiqueta actual dejará de funcionar.') }}">@csrf<button class="btn-secondary w-full" type="submit">{{ __('Nuevo QR') }}</button></form>
                </div>
                <form method="POST" id="desk-delete" class="mt-2" data-confirm="{{ __('¿Borrar este puesto? Si solo quieres que no se reserve, desactívalo.') }}">
                    @csrf @method('DELETE')
                    <button class="btn-danger w-full" type="submit">{{ __('Borrar puesto') }}</button>
                </form>
            </div>

            <a class="btn-sm w-full" href="{{ route('admin.labels') }}" target="_blank" rel="noopener">{{ __('Imprimir etiquetas QR') }}</a>

            <form class="card space-y-3 p-5" method="POST" action="{{ route('admin.desks.import') }}" enctype="multipart/form-data">
                @csrf
                <h2 class="font-bold text-brand-900">{{ __('Importar puestos (CSV)') }}</h2>
                <p class="muted">{{ __('Columnas') }} <code class="font-mono text-xs">codigo;x;y;w;h</code> {{ __('en las unidades del fondo SVG, y opcionalmente') }} <code class="font-mono text-xs">{{ __('perfil') }}</code> {{ __('(p. ej. PRO-BBDD). Los puestos que ya existen conservan reservas y QR: solo cambian de sitio.') }}</p>
                <input class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700" type="file" name="csv" accept=".csv,text/csv" required>
                <label class="flex items-start gap-3"><input class="checkbox mt-0.5" type="checkbox" name="prune" value="1"><span class="text-sm">{{ __('Quitar los puestos que no estén en el CSV') }} <span class="muted block">{{ __('Los que tengan reservas se desactivan en lugar de borrarse.') }}</span></span></label>
                <button class="btn-secondary w-full" type="submit">{{ __('Importar') }}</button>
            </form>

            <form class="card space-y-3 p-5" method="POST" action="{{ route('admin.plan.upload') }}" enctype="multipart/form-data">
                @csrf
                <h2 class="font-bold text-brand-900">{{ __('Fondo del plano') }}</h2>
                <p class="muted">{{ __('SVG (recomendado), PNG o JPG, hasta 10 MB. Del SVG se eliminan scripts, enlaces e imágenes externas. Al cambiarlo, los puestos mantienen su posición relativa.') }}</p>
                <input class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700" type="file" name="image" accept=".svg,image/svg+xml,image/png,image/jpeg" required>
                <button class="btn-secondary w-full" type="submit">{{ __('Subir fondo') }}</button>
            </form>
        </aside>
    </div>
@endsection
