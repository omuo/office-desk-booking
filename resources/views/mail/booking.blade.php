<x-mail::message>
# {{ ['cancelled' => __('Reserva cancelada'), 'released' => __('Reserva liberada')][$kind] ?? __('Reserva confirmada') }}

{{ __('Hola :name,', ['name' => $b->user->username]) }}

{{ ['cancelled' => __('Se ha cancelado tu reserva:'), 'released' => __('Tu reserva se ha liberado porque no se hizo check-in a tiempo:')][$kind] ?? __('Tu reserva está confirmada:') }}

<x-mail::table>
| | |
|:--|:--|
| **{{ __('Puesto') }}** | {{ $b->desk->code }} |
| **{{ __('Etiqueta') }}** | {{ $b->user->desk_label }} |
| **{{ __('Día') }}** | {{ ucfirst($b->date->locale(app()->getLocale())->isoFormat(__('dddd D [de] MMMM [de] YYYY'))) }} |
| **{{ __('Horario') }}** | {{ $b->hours }} |
</x-mail::table>

@if (in_array($kind, ['cancelled', 'released']))
{{ __('El puesto vuelve a estar disponible para los demás. Si tenías la reserva en el calendario, el adjunto la elimina.') }}
@else
{!! __('Abre el adjunto **reserva.ics** para añadirla a tu calendario.') !!}

{!! __('Al llegar, haz **check-in** escaneando el código QR de la mesa durante la primera hora; si no, la reserva se liberará automáticamente.') !!}
@endif

<x-mail::button :url="route('bookings.mine')">{{ __('Ver mis reservas') }}</x-mail::button>

{{ __('Reserva de puestos') }}
</x-mail::message>
