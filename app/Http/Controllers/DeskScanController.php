<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Services\BookingException;
use App\Services\BookingService;
use App\Services\CheckIn;
use Illuminate\Http\Request;

/** Página a la que lleva el QR de cada mesa. */
class DeskScanController extends Controller
{
    public function __construct(private CheckIn $checkin, private BookingService $bookings) {}

    public function show(Request $request, string $token)
    {
        $desk = Desk::with('profile.department')->where('qr_token', $token)->firstOrFail();
        $user = $request->user();
        $now = $this->checkin->now();
        $mine = $this->checkin->bookingFor($user, $desk);
        $current = Booking::active()->with('user.department')->where('desk_id', $desk->id)
            ->whereDate('date', $now->toDateString())->where('start_hour', '<=', $now->hour)->where('end_hour', '>', $now->hour)->first();

        return view('booking.scan', [
            'desk' => $desk, 'token' => $token, 'mine' => $mine, 'current' => $current,
            'deadline' => $mine ? $this->checkin->deadline($mine) : null,
            'quick' => ! $mine && ! $current ? $this->quickWindow($desk, $user) : null,
        ]);
    }

    public function checkIn(Request $request, string $token)
    {
        $desk = Desk::where('qr_token', $token)->firstOrFail();
        $b = $this->checkin->bookingFor($request->user(), $desk);
        if (! $b) {
            return back()->with('error', __('No tienes una reserva de este puesto en este momento.'));
        }
        $this->checkin->checkIn($b);

        return back()->with('status', __('Check-in hecho en el puesto :code. ¡Buen día!', ['code' => $desk->code]));
    }

    /** Reserva rápida: desde la hora actual hasta que el puesto o el usuario estén ocupados. */
    public function quickBook(Request $request, string $token)
    {
        $desk = Desk::where('qr_token', $token)->firstOrFail();
        $w = $this->quickWindow($desk, $request->user());
        if (! $w || isset($w['reason'])) {
            return back()->with('error', $w['reason'] ?? __('Ahora mismo no se puede reservar este puesto.'));
        }
        try {
            $hold = $this->bookings->hold($request->user(), $desk, $w['date'], $w['start'], $w['end']);
            $b = $this->bookings->confirm($request->user(), $hold->token);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }
        $this->checkin->checkIn($b);
        \App\Support\UserMail::queue($b->user, new \App\Mail\BookingMail($b));

        return back()->with('status', __('Reservado y con check-in: puesto :code de :hours.', ['code' => $desk->code, 'hours' => $b->hours]));
    }

    private function quickWindow(Desk $desk, $user): ?array
    {
        $now = $this->checkin->now();
        $close = (int) Setting::get('horario_fin');
        $start = max($now->hour, (int) Setting::get('horario_inicio'));
        if ($start >= $close || ! $desk->active || $desk->floor_plan_id !== FloorPlan::current()?->id || ! $this->bookings->canUse($desk, $user, $now->toDateString())) {
            return null;
        }
        $date = $now->toDateString();
        $next = fn ($q) => $q->active()->whereDate('date', $date)->where('start_hour', '>=', $start)->min('start_hour');
        $end = min($close, $next(Booking::where('desk_id', $desk->id)) ?? $close, $next(Booking::where('user_id', $user->id)) ?? $close);
        $busyNow = Booking::active()->where(fn ($q) => $q->where('desk_id', $desk->id)->orWhere('user_id', $user->id))->overlapping($date, $start, $start + 1)->exists();

        if ($end <= $start || $busyNow) {
            return null;
        }
        // Fijo de otro perfil liberado: solo si la pradera está llena en esa franja
        if ($reason = $this->bookings->denyReason($desk, $user, $date, $start, $end)) {
            return ['reason' => $reason];
        }

        return ['date' => $date, 'start' => $start, 'end' => $end];
    }
}
