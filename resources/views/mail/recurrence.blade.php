<x-mail::message>
# {{ $kind === 'cancelled' ? 'Serie cancelada' : 'Reserva recurrente creada' }}

Hola {{ $r->user->username }},

<x-mail::table>
| | |
|:--|:--|
| **Puesto** | {{ $r->desk->code }} ({{ $r->desk->label }}) |
| **Días** | {{ $r->days_label }} |
| **Periodo** | {{ $r->date_from->format('d/m/Y') }} – {{ $r->date_to->format('d/m/Y') }} |
| **Horario** | {{ sprintf('%02d:00–%02d:00', $r->start_hour, $r->end_hour) }} |
| **{{ $kind === 'cancelled' ? 'Reservas canceladas' : 'Reservas creadas' }}** | {{ $count }} |
</x-mail::table>

@if (count($skipped))
**Días que no se han podido reservar:**

@foreach ($skipped as $d => $why)
- {{ \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') }}: {{ $why }}
@endforeach
@endif

@if ($kind !== 'cancelled')
Recuerda hacer check-in cada día con el QR de la mesa; los días que no vengas, cancela la reserva para que otros puedan usar el puesto.
@endif

<x-mail::button :url="route('bookings.mine')">Ver mis reservas</x-mail::button>

Reserva de puestos
</x-mail::message>
