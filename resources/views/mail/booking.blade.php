<x-mail::message>
# {{ ['cancelled' => 'Reserva cancelada', 'released' => 'Reserva liberada'][$kind] ?? 'Reserva confirmada' }}

Hola {{ $b->user->username }},

{{ ['cancelled' => 'Se ha cancelado tu reserva:', 'released' => 'Tu reserva se ha liberado porque no se hizo check-in a tiempo:'][$kind] ?? 'Tu reserva está confirmada:' }}

<x-mail::table>
| | |
|:--|:--|
| **Puesto** | {{ $b->desk->code }} |
| **Etiqueta** | {{ $b->user->desk_label }} |
| **Día** | {{ ucfirst($b->date->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')) }} |
| **Horario** | {{ $b->hours }} |
</x-mail::table>

@if (in_array($kind, ['cancelled', 'released']))
El puesto vuelve a estar disponible para los demás. Si tenías la reserva en el calendario, el adjunto la elimina.
@else
Abre el adjunto **reserva.ics** para añadirla a tu calendario.

Al llegar, haz **check-in** escaneando el código QR de la mesa durante la primera hora; si no, la reserva se liberará automáticamente.
@endif

<x-mail::button :url="route('bookings.mine')">Ver mis reservas</x-mail::button>

Reserva de puestos
</x-mail::message>
