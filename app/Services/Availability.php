<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Models\User;

/** Estado de cada puesto para una ventana (día + horas), visto por un usuario concreto. */
class Availability
{
    public const FREE = 'libre';
    public const BUSY = 'ocupado';
    public const HELD = 'en_proceso';
    public const MINE = 'mio';
    public const BLOCKED = 'no_disponible';

    public function forWindow(FloorPlan $plan, User $user, string $date, int $start, int $end): array
    {
        $desks = $plan->desks()->with('profile.department')->get();
        $bookings = Booking::active()->with('user.department')->whereIn('desk_id', $desks->pluck('id'))
            ->whereDate('date', $date)->get()->groupBy('desk_id');
        $holds = BookingHold::live()->whereIn('desk_id', $desks->pluck('id'))->overlapping($date, $start, $end)->get()->groupBy('desk_id');
        $released = DeskRelease::whereDate('date', $date)->pluck('desk_id')->flip();
        $service = app(BookingService::class);
        $praderaFree = $service->freePraderaCount($user, $date, $start, $end);
        $openTime = Setting::get('liberacion_fijos_hora');

        return $desks->map(function (Desk $d) use ($bookings, $holds, $released, $user, $start, $end, $praderaFree, $openTime) {
            $dayBookings = $bookings->get($d->id, collect());
            $overlap = $dayBookings->filter(fn ($b) => $b->start_hour < $end && $b->end_hour > $start);
            $own = ! $d->isFixed() || $d->profile_id === $user->profile_id;
            // Fijo de otro perfil: liberado + nadie de su perfil lo ha reservado ese día + pradera llena en la franja
            $profileBooked = $d->isFixed() && $dayBookings->contains(fn ($b) => $b->user?->profile_id === $d->profile_id);
            $note = match (true) {
                ! $d->active => __('Puesto fuera de servicio.'),
                $own => null,
                ! $released->has($d->id) => __('Fijo de otro perfil. Se libera la víspera a las :time si nadie de su perfil lo reserva.', ['time' => $openTime]),
                $profileBooked => __('Fijo de otro perfil: alguien de su perfil lo ha reservado ese día.'),
                $praderaFree > 0 => __('Fijo liberado, pero queda sitio en la pradera. Reserva allí.'),
                default => null,
            };
            $usable = $d->active && $note === null;

            $state = match (true) {
                $overlap->contains('user_id', $user->id) => self::MINE,
                $overlap->isNotEmpty() => self::BUSY,
                ! $usable => self::BLOCKED,
                $holds->has($d->id) && $holds->get($d->id)->where('user_id', '!=', $user->id)->isNotEmpty() => self::HELD,
                default => self::FREE,
            };
            $occupant = $overlap->first()?->user;

            return [
                'id' => $d->id, 'code' => $d->code, 'x' => $d->pos_x, 'y' => $d->pos_y, 'w' => $d->width, 'h' => $d->height,
                'type' => $d->type, 'state' => $state,
                // Franja del perfil (puestos fijos) y su etiqueta
                'color' => $d->isFixed() ? $d->profile?->color_hex : null,
                'profile' => $d->isFixed() ? $d->profile?->label : null,
                'label' => $occupant ? $occupant->desk_label : $d->label,
                'released' => $d->isFixed() && $released->has($d->id),
                // Fijo de otro perfil que se puede reservar porque la pradera está llena
                'overflow' => $usable && ! $own,
                'note' => $overlap->isEmpty() ? $note : null,
                // Franjas ocupadas del día, para mostrar "ocupado 07–11" y elegir otro tramo
                'busy' => $dayBookings->sortBy('start_hour')->map(fn ($b) => sprintf('%02d–%02d', $b->start_hour, $b->end_hour))->values(),
            ];
        })->values()->all();
    }
}
