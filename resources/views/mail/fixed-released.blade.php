<x-mail::message>
# {{ __('Puestos fijos liberados') }}

{!! __('Nadie de su perfil ha reservado estos puestos fijos para el **:date**. Quedan liberados para ese día: si la pradera se llena, cualquier persona podrá reservarlos. Su perfil puede seguir reservándolos con normalidad.', ['date' => e(ucfirst(\Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale())->isoFormat(__('dddd D [de] MMMM'))))]) !!}

{{ __('Si el perfil debe tener siempre a alguien presente, conviene revisarlo.') }}

<x-mail::table>
| {{ __('Puesto') }} | {{ __('Perfil') }} |
|:--|:--|
@foreach ($desks as $d)
| {{ $d['code'] }} | {{ $d['label'] }} |
@endforeach
</x-mail::table>

{{ __('Reserva de puestos') }}
</x-mail::message>
