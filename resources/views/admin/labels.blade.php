<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('Etiquetas QR · Reserva de puestos') }}</title>
    <meta name="robots" content="noindex">
    @vite(['resources/css/app.css'])
    <style>
        @page { size: A4; margin: 10mm; }
        @media print { .no-print { display: none !important; } body { background: #fff; } }
        .label-sheet { display: grid; grid-template-columns: repeat(3, 1fr); gap: 4mm; }
        .qr-label { break-inside: avoid; border: 1px dashed #c3ced9; border-radius: 3mm; padding: 4mm; text-align: center; height: 62mm; display: flex; flex-direction: column; align-items: center; justify-content: space-between; }
        .qr-label svg { width: 34mm; height: 34mm; }
    </style>
</head>
<body class="bg-slate-100 p-6 text-slate-800">
    <div class="no-print mx-auto mb-6 flex max-w-4xl flex-wrap items-end justify-between gap-3 rounded-xl bg-white p-4 shadow-sm">
        <form class="flex items-end gap-2" method="GET">
            <div><label class="label" for="desde">{{ __('De la columna') }}</label><input class="input w-24" id="desde" name="desde" type="number" min="1" value="{{ request('desde') }}"></div>
            <div><label class="label" for="hasta">{{ __('a la') }}</label><input class="input w-24" id="hasta" name="hasta" type="number" min="1" value="{{ request('hasta') }}"></div>
            <button class="btn-secondary" type="submit">{{ __('Filtrar') }}</button>
        </form>
        <div class="flex gap-2"><a class="btn-secondary" href="{{ route('admin.plan') }}">{{ __('Volver') }}</a><button class="btn-sm" type="button" data-print>Imprimir ({{ $desks->count() }})</button></div>
    </div>
    <div class="label-sheet mx-auto max-w-4xl">
        @foreach ($desks as $d)
            <div class="qr-label bg-white">
                <div class="text-[9pt] font-semibold uppercase tracking-widest text-slate-500">{{ __('Puesto') }}</div>
                <div class="font-sign text-[34pt] font-bold leading-none text-brand-900">{{ $d->code }}</div>
                @if ($d->isFixed() && $d->profile)
                    <div class="-mt-1 flex items-center gap-1.5 text-[10pt] font-semibold text-slate-700"><span class="inline-block h-2.5 w-2.5 rounded-sm" style="background: {{ $d->profile->color_hex }}"></span>{{ $d->profile->label }}</div>
                @else
                    <div class="-mt-1 text-[10pt] font-semibold text-slate-500">{{ __('Pradera') }}</div>
                @endif
                {!! \App\Services\Qr::svg(route('desk.scan', $d->qr_token)) !!}
                <div class="text-[8pt] text-slate-500">{{ __('Escanea para hacer check-in o reservar') }}</div>
            </div>
        @endforeach
    </div>
    <script src="{{ Vite::asset('resources/js/print.js') }}" type="module"></script>
</body>
</html>
