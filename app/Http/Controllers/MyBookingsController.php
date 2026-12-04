<?php

namespace App\Http\Controllers;

use App\Mail\BookingMail;
use App\Models\Booking;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

class MyBookingsController extends Controller
{
    public function index(Request $request)
    {
        $today = now()->toDateString();
        $hour = now()->hour;
        $base = Booking::with('desk')->where('user_id', $request->user()->id);

        $upcoming = (clone $base)->active()
            ->where(fn ($q) => $q->whereDate('date', '>', $today)->orWhere(fn ($w) => $w->whereDate('date', $today)->where('end_hour', '>', $hour)))
            ->orderBy('date')->orderBy('start_hour')->get();
        $history = (clone $base)->whereNotIn('id', $upcoming->pluck('id'))->whereDate('date', '>=', now()->subMonths(6)->toDateString())
            ->orderByDesc('date')->orderByDesc('start_hour')->limit(50)->get();

        $series = \App\Models\Recurrence::with('desk')->where('user_id', $request->user()->id)->whereNull('cancelled_at')
            ->whereDate('date_to', '>=', $today)->withCount(['bookings as pending' => fn ($q) => $q->active()->whereDate('date', '>=', $today)])->get();
        $canRecur = app(\App\Services\RecurrenceService::class)->desksFor($request->user())->isNotEmpty();

        return view('booking.mine', compact('upcoming', 'history', 'series', 'canRecur'));
    }

    /** Cancela una reserva no empezada, o termina antes una reserva en curso (libera las horas restantes). */
    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        if ($booking->status !== Booking::CONFIRMED) {
            return back()->with('error', __('Esa reserva ya no está activa.'));
        }
        $now = Carbon::now(config('app.timezone'));
        $isToday = $booking->date->isSameDay($now);

        if ($booking->date->lt($now->copy()->startOfDay()) || ($isToday && $booking->end_hour <= $now->hour)) {
            return back()->with('error', __('Esa reserva ya ha terminado.'));
        }

        $started = $isToday && $booking->start_hour <= $now->hour;
        if ($started && $now->hour + 1 < $booking->end_hour) {
            $old = $booking->end_hour;
            $booking->update(['end_hour' => $now->hour + 1]);
            Audit::log('booking.shortened', $booking, ['end_hour' => $old], ['end_hour' => $booking->end_hour]);

            return back()->with('status', __('Reserva terminada a las :hour:00. El puesto queda libre a partir de esa hora.', ['hour' => $booking->end_hour]));
        }
        if ($started) {
            return back()->with('error', __('La reserva termina en esta misma hora; no hay nada que liberar.'));
        }

        $booking->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
        \App\Support\UserMail::queue($booking->user, new BookingMail($booking, 'cancelled'));

        return back()->with('status', __('Reserva del puesto :code cancelada.', ['code' => $booking->desk->code]));
    }
}
