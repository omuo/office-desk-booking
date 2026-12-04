@extends('admin.layout')
@section('title', 'Parámetros')
@section('admin')
    @php
        $f = fn ($name, $label, $help, $type = 'number', $attrs = '') => compact('name', 'label', 'help', 'type', 'attrs');
        $groups = [
            'Horario y reservas' => [
                $f('horario_inicio', 'Hora de inicio', 'Primera hora reservable (0–23).', 'number', 'min=0 max=23'),
                $f('horario_fin', 'Hora de fin', 'Hora a la que termina la última franja.', 'number', 'min=1 max=24'),
                $f('antelacion_meses', 'Antelación máxima (meses)', 'Hasta cuándo se puede reservar.', 'number', 'min=1 max=12'),
                $f('prereserva_minutos', 'Pre-reserva (minutos)', 'Bloqueo mientras el usuario confirma.', 'number', 'min=1 max=15'),
            ],
            'Check-in y puestos fijos' => [
                $f('checkin_minutos', 'Margen de check-in (minutos)', 'Pasado este tiempo sin check-in, la reserva se libera.', 'number', 'min=15 max=240'),
                $f('liberacion_fijos_hora', 'Hora de liberación de fijos', 'La víspera: cada fijo sin reservas de su perfil se libera y se avisa. Otros solo pueden ocuparlo si la pradera está llena.', 'time'),
            ],
            'Correo y retención' => [
                $f('correo_admin', 'Correo administrativo', 'Recibe copia de las reservas y los avisos.', 'email'),
                $f('retencion_reservas_meses', 'Histórico de reservas (meses)', 'Después se borran automáticamente.', 'number', 'min=1 max=60'),
                $f('retencion_auditoria_meses', 'Auditoría (meses)', 'Mínimo 6.', 'number', 'min=6 max=60'),
            ],
        ];
    @endphp
    <form method="POST" action="{{ route('admin.settings') }}" class="space-y-5">
        @csrf @method('PUT')
        @foreach ($groups as $title => $fields)
            <section class="card p-6">
                <h2 class="mb-4 text-lg font-bold text-brand-900">{{ $title }}</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    @foreach ($fields as $fl)
                        <div>
                            <label class="label" for="{{ $fl['name'] }}">{{ $fl['label'] }}</label>
                            <input class="input" id="{{ $fl['name'] }}" name="{{ $fl['name'] }}" type="{{ $fl['type'] }}" value="{{ old($fl['name'], $s[$fl['name']]) }}" {!! $fl['attrs'] !!} required>
                            <p class="muted mt-1">{{ $fl['help'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
        <section class="card p-6">
            <h2 class="mb-1 text-lg font-bold text-brand-900">Días laborables</h2>
            <p class="muted mb-4">Los días no marcados no se pueden reservar. Los festivos se gestionan en <a class="link" href="{{ route('admin.calendar') }}">Calendario</a>.</p>
            <div class="flex flex-wrap gap-2">
                @foreach (['L' => 1, 'M' => 2, 'X' => 3, 'J' => 4, 'V' => 5, 'S' => 6, 'D' => 7] as $l => $n)
                    <label class="cursor-pointer"><input class="peer sr-only" type="checkbox" name="dias_laborables[]" value="{{ $n }}" @checked(in_array($n, old('dias_laborables', $s['dias_laborables'])))>
                        <span class="flex h-11 w-11 items-center justify-center rounded-full font-semibold ring-1 ring-slate-300 peer-checked:bg-brand-700 peer-checked:text-white peer-checked:ring-brand-700">{{ $l }}</span></label>
                @endforeach
            </div>
        </section>
        <button class="btn-sm" type="submit">Guardar parámetros</button>
    </form>
@endsection
