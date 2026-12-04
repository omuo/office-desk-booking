<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\Recurrence;
use App\Models\User;
use Illuminate\Support\Carbon;
use Carbon\CarbonPeriod;

class RecurrenceService
{
    public function __construct(private BookingService $bookings) {}

    /** Puestos que el usuario puede reservar de forma recurrente: los fijos de su perfil. */
    public function desksFor(User $user)
    {
        return $user->profile_id
            ? Desk::active()->where('type', Desk::FIXED)->where('profile_id', $user->profile_id)->orderBy('number')->get()
            : collect();
    }

    /**
     * Crea la serie y reserva cada día posible. Los días que no se pueden reservar
     * (ocupado, festivo con otra reserva…) se devuelven con el motivo, sin abortar el resto.
     *
     * @return array{0: Recurrence, 1: int, 2: array<string, string>}
     */
    public function create(User $user, Desk $desk, array $weekdays, string $from, string $to, int $start, int $end): array
    {
        if (! $this->desksFor($user)->contains('id', $desk->id)) {
            throw new BookingException(__('Solo puedes reservar de forma recurrente los puestos fijos de tu perfil.'));
        }
        // Valida horas y límites de fechas con las reglas generales
        // Los extremos del periodo pueden ser festivos o fin de semana: se validan horas y límites, y esos días se saltan después
        $this->bookings->window($from, $start, $end, checkCalendar: false);
        $this->bookings->window($to, $start, $end, checkCalendar: false);
        if (Carbon::parse($to)->lt(Carbon::parse($from))) {
            throw new BookingException(__('La fecha final debe ser posterior a la inicial.'));
        }

        $rec = Recurrence::create(['user_id' => $user->id, 'desk_id' => $desk->id, 'weekdays' => implode(',', $weekdays),
            'date_from' => $from, 'date_to' => $to, 'start_hour' => $start, 'end_hour' => $end]);

        $created = 0;
        $skipped = [];
        foreach (CarbonPeriod::create($from, $to) as $day) {
            if (! in_array($day->dayOfWeekIso, $weekdays, true)) {
                continue;
            }
            try {
                $this->bookings->book($user, $desk, $day->toDateString(), $start, $end, $rec->id);
                $created++;
            } catch (BookingException $e) {
                $skipped[$day->toDateString()] = $e->getMessage();
            }
        }
        Audit::log('recurrence.created', $rec, null, ['created' => $created, 'skipped' => count($skipped)]);

        return [$rec, $created, $skipped];
    }

    /** Cancela la serie: anula las reservas futuras aún no empezadas. Devuelve cuántas. */
    public function cancel(Recurrence $rec): int
    {
        $now = Carbon::now(config('app.timezone'));
        $n = Booking::active()->where('recurrence_id', $rec->id)
            ->where(fn ($q) => $q->whereDate('date', '>', $now->toDateString())
                ->orWhere(fn ($w) => $w->whereDate('date', $now->toDateString())->where('start_hour', '>', $now->hour)))
            ->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
        $rec->update(['cancelled_at' => now()]);
        Audit::log('recurrence.cancelled', $rec, null, ['cancelled_bookings' => $n]);

        return $n;
    }
}
