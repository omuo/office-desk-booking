<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Reglas de reserva y control de concurrencia.
 * Dos capas: pre-reserva temporal + transacción con bloqueo de fila (SELECT … FOR UPDATE)
 * sobre el usuario y el puesto, de modo que nunca puede haber dos reservas solapadas.
 */
class BookingService
{
    /** Normaliza y valida la ventana pedida. Devuelve [fecha Y-m-d, inicio, fin]. */
    public function window(?string $date, $start, $end, bool $strict = true, bool $checkCalendar = true): array
    {
        $tz = config('app.timezone');
        $open = (int) Setting::get('horario_inicio');
        $close = (int) Setting::get('horario_fin');
        $now = Carbon::now($tz);

        $day = $date ? Carbon::parse($date, $tz)->startOfDay() : $this->defaultDay();
        $start = $start === null || $start === '' ? $open : (int) $start;
        $end = $end === null || $end === '' ? $close : (int) $end;

        if (! $strict) {
            $start = max($open, min($start, $close - 1));
            $end = max($start + 1, min($end, $close));

            return [$day->toDateString(), $start, $end];
        }
        if ($start < $open || $end > $close || $start >= $end) {
            throw new BookingException(__('El horario reservable es de :from a :to.', ['from' => sprintf('%02d:00', $open), 'to' => sprintf('%02d:00', $close)]));
        }
        if ($day->lt($now->copy()->startOfDay())) {
            throw new BookingException(__('No se puede reservar en días pasados.'));
        }
        if ($day->isSameDay($now) && $end <= $now->hour) {
            throw new BookingException(__('Esa franja ya ha terminado.'));
        }
        if ($checkCalendar && ($reason = app(OfficeCalendar::class)->closedReason($day))) {
            throw new BookingException(__('No se puede reservar ese día: :reason.', ['reason' => $reason]));
        }
        if ($day->gt($now->copy()->addMonths((int) Setting::get('antelacion_meses'))->endOfDay())) {
            throw new BookingException(__('Solo se puede reservar con :n meses de antelación como máximo.', ['n' => Setting::get('antelacion_meses')]));
        }

        return [$day->toDateString(), $start, $end];
    }

    /** Día por defecto: hoy, o mañana si el horario de hoy ya ha terminado. */
    public function defaultDay(): Carbon
    {
        $now = Carbon::now(config('app.timezone'));

        $day = $now->hour >= (int) Setting::get('horario_fin') ? $now->copy()->addDay()->startOfDay() : $now->copy()->startOfDay();

        return app(OfficeCalendar::class)->nextOpen($day);
    }

    /**
     * Permiso básico del día (sin mirar la franja): puesto activo y, si es fijo de otro perfil,
     * que esté liberado y que nadie de su perfil lo tenga reservado ese día.
     * La condición de "pradera llena" depende de la franja y la comprueba denyReason().
     */
    public function canUse(Desk $desk, User $user, string $date): bool
    {
        if (! $desk->active) {
            return false;
        }
        if (! $desk->isFixed() || $desk->profile_id === $user->profile_id) {
            return true;
        }

        return $this->isReleased($desk, $date) && ! $this->profileHasBooking($desk, $date);
    }

    /**
     * Motivo por el que el usuario no puede reservar el puesto en esa franja, o null si puede.
     * Regla de desbordamiento: un fijo liberado solo lo reserva alguien de fuera del perfil
     * cuando no queda ningún puesto de la pradera libre en toda la franja pedida.
     */
    public function denyReason(Desk $desk, User $user, string $date, int $start, int $end): ?string
    {
        if (! $desk->active) {
            return __('Ese puesto no está disponible.');
        }
        if (! $desk->isFixed() || $desk->profile_id === $user->profile_id) {
            return null;
        }
        if (! $this->isReleased($desk, $date)) {
            return __('Es un puesto fijo de otro perfil. Solo se libera la víspera a las :time si nadie de su perfil lo ha reservado.', ['time' => Setting::get('liberacion_fijos_hora')]);
        }
        if ($this->profileHasBooking($desk, $date)) {
            return __('Es un puesto fijo de otro perfil y alguien de ese perfil lo tiene reservado ese día.');
        }
        if ($this->freePraderaCount($user, $date, $start, $end) > 0) {
            return __('Queda sitio en la pradera. Los fijos liberados solo se pueden reservar cuando la pradera está llena.');
        }

        return null;
    }

    public function isReleased(Desk $desk, string $date): bool
    {
        return DeskRelease::where('desk_id', $desk->id)->whereDate('date', $date)->exists();
    }

    /** ¿Alguien del perfil dueño del puesto tiene una reserva activa en él ese día (aunque sea parcial)? */
    public function profileHasBooking(Desk $desk, string $date): bool
    {
        return Booking::active()->where('desk_id', $desk->id)->whereDate('date', $date)
            ->whereHas('user', fn ($q) => $q->where('profile_id', $desk->profile_id))->exists();
    }

    /**
     * Puestos de la pradera del plano actual libres durante toda la franja: activos, sin reservas
     * que se solapen y sin pre-reservas en curso de otras personas.
     */
    public function freePraderaCount(User $user, string $date, int $start, int $end): int
    {
        $plan = FloorPlan::current();
        if (! $plan) {
            return 0;
        }

        return Desk::active()->where('floor_plan_id', $plan->id)->where('type', Desk::PRADERA)
            ->whereDoesntHave('bookings', fn ($q) => $q->active()->overlapping($date, $start, $end))
            ->whereDoesntHave('holds', fn ($q) => $q->live()->where('user_id', '!=', $user->id)->overlapping($date, $start, $end))
            ->count();
    }

    /** Crea (o renueva) la pre-reserva del usuario sobre el puesto. */
    public function hold(User $user, Desk $desk, string $date, int $start, int $end): BookingHold
    {
        return DB::transaction(function () use ($user, $desk, $date, $start, $end) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $desk = Desk::whereKey($desk->id)->lockForUpdate()->firstOrFail();

            $this->assertBookable($user, $desk, $date, $start, $end);
            BookingHold::where('user_id', $user->id)->delete();   // una sola pre-reserva por usuario

            return BookingHold::create([
                'desk_id' => $desk->id, 'user_id' => $user->id, 'date' => $date, 'start_hour' => $start, 'end_hour' => $end,
                'token' => Str::random(40), 'expires_at' => now()->addMinutes((int) Setting::get('prereserva_minutos')),
            ]);
        });
    }

    /** Convierte la pre-reserva en reserva, revalidando todo dentro de la transacción. */
    public function confirm(User $user, string $token): Booking
    {
        return DB::transaction(function () use ($user, $token) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $hold = BookingHold::where('token', $token)->where('user_id', $user->id)->lockForUpdate()->first();
            if (! $hold || $hold->expires_at->isPast()) {
                $hold?->delete();
                throw new BookingException(__('La pre-reserva ha caducado. Vuelve a elegir el puesto.'));
            }
            $desk = Desk::whereKey($hold->desk_id)->lockForUpdate()->firstOrFail();
            $date = $hold->date->toDateString();

            $this->assertBookable($user, $desk, $date, $hold->start_hour, $hold->end_hour, ignoreHold: $hold->id);

            $booking = Booking::create([
                'desk_id' => $desk->id, 'user_id' => $user->id, 'date' => $date,
                'start_hour' => $hold->start_hour, 'end_hour' => $hold->end_hour,
            ]);
            $hold->delete();

            return $booking;
        });
    }

    /** Reserva directa (sin pre-reserva), con los mismos bloqueos y comprobaciones. Usada por las recurrentes. */
    public function book(User $user, Desk $desk, string $date, int $start, int $end, ?int $recurrenceId = null): Booking
    {
        return DB::transaction(function () use ($user, $desk, $date, $start, $end, $recurrenceId) {
            User::whereKey($user->id)->lockForUpdate()->first();
            $desk = Desk::whereKey($desk->id)->lockForUpdate()->firstOrFail();
            $this->assertBookable($user, $desk, $date, $start, $end);

            return Booking::create(['desk_id' => $desk->id, 'user_id' => $user->id, 'date' => $date,
                'start_hour' => $start, 'end_hour' => $end, 'recurrence_id' => $recurrenceId]);
        });
    }

    public function releaseHold(User $user, string $token): void
    {
        BookingHold::where('token', $token)->where('user_id', $user->id)->delete();
    }

    public function purgeExpiredHolds(): int
    {
        return BookingHold::where('expires_at', '<=', now())->delete();
    }

    /** Todas las comprobaciones de negocio. Debe llamarse con el puesto y el usuario bloqueados. */
    private function assertBookable(User $user, Desk $desk, string $date, int $start, int $end, ?int $ignoreHold = null): void
    {
        $this->window($date, $start, $end);   // revalida horario y fechas

        $plan = FloorPlan::current();
        if (! $plan || $desk->floor_plan_id !== $plan->id) {
            throw new BookingException(__('Ese puesto no pertenece al plano actual.'));
        }
        if ($reason = $this->denyReason($desk, $user, $date, $start, $end)) {
            throw new BookingException($reason);
        }
        if (Booking::active()->where('desk_id', $desk->id)->overlapping($date, $start, $end)->exists()) {
            throw new BookingException(__('Este puesto acaba de ser reservado por otra persona en esa franja.'));
        }
        if (BookingHold::live()->where('desk_id', $desk->id)->where('user_id', '!=', $user->id)
            ->when($ignoreHold, fn ($q) => $q->where('id', '!=', $ignoreHold))->overlapping($date, $start, $end)->exists()) {
            throw new BookingException(__('Otra persona está reservando este puesto ahora mismo. Prueba con otro o espera unos minutos.'));
        }
        if (Booking::active()->where('user_id', $user->id)->overlapping($date, $start, $end)->exists()) {
            throw new BookingException(__('Ya tienes una reserva que se solapa con esa franja.'));
        }
    }
}
