<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\BookingHold;
use App\Models\Desk;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Services\Availability;
use App\Services\BookingException;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings, private Availability $availability) {}

    public function index(Request $request)
    {
        [$date, $start, $end] = $this->bookings->window($request->query('fecha'), $request->query('desde'), $request->query('hasta'), strict: false);
        $plan = FloorPlan::current();
        $closed = app(\App\Services\OfficeCalendar::class)->closedReason($date);
        $desks = $plan ? $this->availability->forWindow($plan, $request->user(), $date, $start, $end) : [];
        if ($closed) {
            $desks = array_map(fn ($d) => $d['state'] === 'libre' ? ['state' => 'no_disponible'] + $d : $d, $desks);
        }

        return view('booking.index', [
            'plan' => $plan, 'desks' => $desks, 'date' => Carbon::parse($date), 'start' => $start, 'end' => $end,
            'open' => (int) Setting::get('horario_inicio'), 'close' => (int) Setting::get('horario_fin'),
            'counts' => collect($desks)->countBy('state'),
            'closed' => app(\App\Services\OfficeCalendar::class)->closedReason($date),
            'days' => $this->dayStrip(),
            'picker' => $this->pickerData(),
            'today' => Booking::active()->with('desk')->where('user_id', $request->user()->id)->whereDate('date', now()->toDateString())
                ->where('end_hour', '>', now()->hour)->orderBy('start_hour')->first(),
            'mine' => Booking::active()->with('desk')->where('user_id', $request->user()->id)
                ->whereDate('date', '>=', now()->toDateString())->orderBy('date')->orderBy('start_hour')->limit(5)->get(),
        ]);
    }

    /** Próximos 14 días para la tira de fechas, marcando los cerrados. */
    private function dayStrip(): array
    {
        $cal = app(\App\Services\OfficeCalendar::class);
        $d = now()->startOfDay();

        return collect(range(0, 13))->map(function ($i) use ($d, $cal) {
            $day = $d->copy()->addDays($i);

            return ['date' => $day->toDateString(), 'dow' => ucfirst(rtrim($day->locale(app()->getLocale())->isoFormat('ddd'), '.')),
                'num' => $day->format('j'), 'month' => $day->locale(app()->getLocale())->isoFormat('MMM'), 'closed' => $cal->closedReason($day)];
        })->all();
    }

    /** Datos del calendario de «Otra fecha»: rango reservable, días laborables y cierres en ese rango. */
    private function pickerData(): array
    {
        $min = now()->startOfDay();
        $max = now()->addMonths((int) Setting::get('antelacion_meses'))->startOfDay();

        return [
            'min' => $min->toDateString(), 'max' => $max->toDateString(),
            'workdays' => app(\App\Services\OfficeCalendar::class)->workdays(),
            'closed' => \App\Models\ClosedDay::whereDate('date', '>=', $min->toDateString())->whereDate('date', '<=', $max->toDateString())
                ->get()->mapWithKeys(fn ($c) => [$c->date->toDateString() => $c->name])->all(),
        ];
    }

    /** Estado actualizado para el refresco periódico de la pantalla. */
    public function availability(Request $request)
    {
        [$date, $start, $end] = $this->bookings->window($request->query('fecha'), $request->query('desde'), $request->query('hasta'), strict: false);
        $plan = FloorPlan::current();

        return response()->json($plan ? $this->availability->forWindow($plan, $request->user(), $date, $start, $end) : []);
    }

    public function hold(Request $request)
    {
        $data = $request->validate([
            'desk_id' => ['required', 'integer', 'exists:desks,id'],
            'fecha' => ['required', 'date_format:Y-m-d'], 'desde' => ['required', 'integer'], 'hasta' => ['required', 'integer'],
        ]);
        try {
            [$date, $start, $end] = $this->bookings->window($data['fecha'], $data['desde'], $data['hasta']);
            $hold = $this->bookings->hold($request->user(), Desk::findOrFail($data['desk_id']), $date, $start, $end);
        } catch (BookingException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('booking.confirm', $hold->token);
    }

    public function confirmForm(Request $request, string $token)
    {
        $hold = BookingHold::with('desk.profile.department')->where('token', $token)->where('user_id', $request->user()->id)->first();
        if (! $hold || $hold->expires_at->isPast()) {
            return redirect()->route('home')->with('error', __('La pre-reserva ha caducado. Vuelve a elegir el puesto.'));
        }

        return view('booking.confirm', ['hold' => $hold, 'seconds' => (int) now()->diffInSeconds($hold->expires_at, false)]);
    }

    public function confirm(Request $request, string $token)
    {
        try {
            $booking = $this->bookings->confirm($request->user(), $token);
        } catch (BookingException $e) {
            return redirect()->route('home')->with('error', $e->getMessage());
        }
        $booking->load('desk');
        \App\Support\UserMail::queue($booking->user, new \App\Mail\BookingMail($booking));

        return redirect()->route('home', ['fecha' => $booking->date->toDateString(), 'desde' => $booking->start_hour, 'hasta' => $booking->end_hour])
            ->with('status', __('Reserva confirmada: puesto :code el :date de :hours.', ['code' => $booking->desk->code, 'date' => $booking->date->format('d/m/Y'), 'hours' => $booking->hours]));
    }

    public function cancelHold(Request $request, string $token)
    {
        $hold = BookingHold::where('token', $token)->where('user_id', $request->user()->id)->first();
        $this->bookings->releaseHold($request->user(), $token);

        return redirect()->route('home', $hold ? ['fecha' => $hold->date->toDateString(), 'desde' => $hold->start_hour, 'hasta' => $hold->end_hour] : [])
            ->with('status', __('Pre-reserva cancelada.'));
    }
}
