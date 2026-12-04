<?php

namespace App\Http\Controllers;

use App\Mail\RecurrenceMail;
use App\Models\Desk;
use App\Models\Recurrence;
use App\Models\Setting;
use App\Services\BookingException;
use App\Services\RecurrenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class RecurrenceController extends Controller
{
    public function __construct(private RecurrenceService $svc) {}

    public function create(Request $request)
    {
        $desks = $this->svc->desksFor($request->user());
        abort_if($desks->isEmpty(), 403, __('Las reservas recurrentes son para usuarios con puesto fijo.'));

        return view('booking.recurrence', [
            'desks' => $desks, 'open' => (int) Setting::get('horario_inicio'), 'close' => (int) Setting::get('horario_fin'),
            'max' => now()->addMonths((int) Setting::get('antelacion_meses'))->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'desk_id' => ['required', 'integer', 'exists:desks,id'],
            'dias' => ['required', 'array', 'min:1'], 'dias.*' => ['integer', 'between:1,7'],
            'desde_fecha' => ['required', 'date_format:Y-m-d'], 'hasta_fecha' => ['required', 'date_format:Y-m-d', 'after_or_equal:desde_fecha'],
            'desde' => ['required', 'integer'], 'hasta' => ['required', 'integer', 'gt:desde'],
        ], ['dias.required' => __('Elige al menos un día de la semana.'), 'hasta.gt' => __('La hora de fin debe ser posterior a la de inicio.')]);

        try {
            [$rec, $created, $skipped] = $this->svc->create($request->user(), Desk::findOrFail($data['desk_id']),
                array_map('intval', $data['dias']), $data['desde_fecha'], $data['hasta_fecha'], (int) $data['desde'], (int) $data['hasta']);
        } catch (BookingException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
        \App\Support\UserMail::queue($request->user(), new RecurrenceMail($rec, 'created', $created, $skipped));

        return redirect()->route('bookings.mine')->with('status', __('Serie creada: :n reservas.', ['n' => $created]).(count($skipped) ? ' '.__(':n días no se han podido reservar (te lo detallamos por correo).', ['n' => count($skipped)]) : ''))
            ->with('skipped', $skipped);
    }

    public function cancel(Request $request, Recurrence $recurrence)
    {
        abort_unless($recurrence->user_id === $request->user()->id, 403);
        if ($recurrence->cancelled_at) {
            return back()->with('error', __('Esa serie ya estaba cancelada.'));
        }
        $n = $this->svc->cancel($recurrence);
        \App\Support\UserMail::queue($request->user(), new RecurrenceMail($recurrence, 'cancelled', $n));

        return back()->with('status', __('Serie cancelada: :n reservas futuras anuladas.', ['n' => $n]));
    }
}
