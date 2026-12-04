<x-mail::message>
# Puestos fijos liberados

Nadie de su perfil ha reservado estos puestos fijos para el **{{ ucfirst(\Illuminate\Support\Carbon::parse($date)->locale('es')->isoFormat('dddd D [de] MMMM')) }}**. Quedan liberados para ese día: si la pradera se llena, cualquier persona podrá reservarlos. Su perfil puede seguir reservándolos con normalidad.

Si el perfil debe tener siempre a alguien presente, conviene revisarlo.

<x-mail::table>
| Puesto | Perfil |
|:--|:--|
@foreach ($desks as $d)
| {{ $d['code'] }} | {{ $d['label'] }} |
@endforeach
</x-mail::table>

Reserva de puestos
</x-mail::message>
