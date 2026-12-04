<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BookingMail;
use App\Models\Booking;
use App\Models\ClosedDay;
use App\Services\Audit;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class CalendarController extends Controller
{
    public function index()
    {
        return view('admin.calendar', [
            'days' => ClosedDay::whereDate('date', '>=', now()->startOfYear()->toDateString())->orderBy('date')->get(),
        ]);
    }

    /** Añade un día o un rango (p. ej. cierre de Navidad). Las reservas de esos días se cancelan y se avisa. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'desde' => ['required', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'name' => ['required', 'string', 'max:100'],
        ], ['name.required' => __('Indica el motivo (p. ej. Navidad o Fiesta local).')]);
        $to = ($data['hasta'] ?? null) ?: $data['desde'];
        if (count(CarbonPeriod::create($data['desde'], $to)) > 31) {
            return back()->withInput()->withErrors(['hasta' => __('Como máximo 31 días seguidos.')]);
        }

        $added = 0;
        $cancelled = 0;
        foreach (CarbonPeriod::create($data['desde'], $to) as $d) {
            $day = ClosedDay::firstOrCreate(['date' => $d->toDateString()], ['name' => $data['name']]);
            $added += $day->wasRecentlyCreated ? 1 : 0;
            Booking::active()->with('desk', 'user')->whereDate('date', $d->toDateString())->get()
                ->each(function (Booking $b) use (&$cancelled) {
                    $b->update(['status' => Booking::CANCELLED, 'cancelled_at' => now()]);
                    \App\Support\UserMail::queue($b->user, new BookingMail($b, 'cancelled'));
                    $cancelled++;
                });
        }
        if ($cancelled) {
            Audit::log('calendar.bookings_cancelled', null, null, ['desde' => $data['desde'], 'hasta' => $to, 'bookings' => $cancelled]);
        }

        return back()->with('status', __(':n días añadidos.', ['n' => $added]).($cancelled ? ' '.__('Se han cancelado :n reservas de esos días y se ha avisado a sus usuarios.', ['n' => $cancelled]) : ''));
    }

    public function destroy(ClosedDay $closedDay)
    {
        $closedDay->delete();

        return back()->with('status', __('Día eliminado del calendario: vuelve a ser reservable.'));
    }
}
