<?php

namespace App\Services;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\Desk;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CheckIn
{
    /** Margen previo: se permite hacer check-in hasta 15 min antes del inicio. */
    public const EARLY_MINUTES = 15;

    public function now(): Carbon
    {
        return Carbon::now(config('app.timezone'));
    }

    /** Reserva del usuario en ese puesto que admite check-in ahora mismo. */
    public function bookingFor(User $user, Desk $desk): ?Booking
    {
        $now = $this->now();

        return Booking::active()->where('user_id', $user->id)->where('desk_id', $desk->id)
            ->whereDate('date', $now->toDateString())
            ->where('end_hour', '>', $now->hour)
            ->orderBy('start_hour')->get()
            ->first(fn (Booking $b) => $now->gte($this->start($b)->subMinutes(self::EARLY_MINUTES)));
    }

    public function start(Booking $b): Carbon
    {
        return Carbon::parse($b->date->toDateString(), config('app.timezone'))->setTime($b->start_hour, 0);
    }

    /** Límite para hacer check-in: inicio + margen, o creación + margen si se reservó ya empezada. */
    public function deadline(Booking $b): Carbon
    {
        $mins = (int) Setting::get('checkin_minutos');
        $byStart = $this->start($b)->addMinutes($mins);
        $byCreation = $b->created_at->copy()->setTimezone(config('app.timezone'))->addMinutes($mins);

        return $byStart->max($byCreation);
    }

    public function checkIn(Booking $b): void
    {
        if (! $b->checked_in_at) {
            $b->update(['checked_in_at' => now()]);
            Audit::log('booking.checkin', $b, null, ['desk' => $b->desk->code]);
        }
    }

    /** Libera las reservas de hoy sin check-in pasado el margen. Devuelve cuántas. */
    public function releaseNoShows(): int
    {
        $now = $this->now();
        $n = 0;
        Booking::active()->with('desk', 'user')->whereNull('checked_in_at')->whereDate('date', $now->toDateString())
            ->where('start_hour', '<=', $now->hour)->get()
            ->each(function (Booking $b) use ($now, &$n) {
                if ($now->lt($this->deadline($b))) {
                    return;
                }
                $released = DB::transaction(function () use ($b) {
                    $fresh = Booking::whereKey($b->id)->lockForUpdate()->first();
                    if ($fresh->status !== Booking::CONFIRMED || $fresh->checked_in_at) {
                        return false;
                    }
                    $fresh->update(['status' => Booking::RELEASED]);

                    return true;
                });
                if ($released) {
                    $n++;
                    \App\Support\UserMail::queue($b->user, new BookingMail($b->fresh(), 'released'));
                }
            });

        return $n;
    }
}
