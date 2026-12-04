<x-mail::message>
# {{ $kind === 'cancelled' ? __('Serie cancelada') : __('Reserva recurrente creada') }}

{{ __('Hola :name,', ['name' => $r->user->username]) }}

<x-mail::table>
| | |
|:--|:--|
| **{{ __('Puesto') }}** | {{ $r->desk->code }} ({{ $r->desk->label }}) |
| **{{ __('Días') }}** | {{ $r->days_label }} |
| **{{ __('Periodo') }}** | {{ $r->date_from->format('d/m/Y') }} – {{ $r->date_to->format('d/m/Y') }} |
| **{{ __('Horario') }}** | {{ sprintf('%02d:00–%02d:00', $r->start_hour, $r->end_hour) }} |
| **{{ $kind === 'cancelled' ? __('Reservas canceladas') : __('Reservas creadas') }}** | {{ $count }} |
</x-mail::table>

@if (count($skipped))
**{{ __('Días que no se han podido reservar:') }}**

@foreach ($skipped as $d => $why)
- {{ \Illuminate\Support\Carbon::parse($d)->format('d/m/Y') }}: {{ $why }}
@endforeach
@endif

@if ($kind !== 'cancelled')
{{ __('Recuerda hacer check-in cada día con el QR de la mesa; los días que no vengas, cancela la reserva para que otros puedan usar el puesto.') }}
@endif

<x-mail::button :url="route('bookings.mine')">{{ __('Ver mis reservas') }}</x-mail::button>

{{ __('Reserva de puestos') }}
</x-mail::message>
