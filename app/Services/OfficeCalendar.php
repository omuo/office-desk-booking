<?php

namespace App\Services;

use App\Models\ClosedDay;
use App\Models\Setting;
use Illuminate\Support\Carbon;

/** Días en que la oficina abre: días laborables de la semana menos festivos y cierres. */
class OfficeCalendar
{
    /** Motivo por el que está cerrada, o null si abre. */
    public function closedReason(string|Carbon $date): ?string
    {
        $d = $date instanceof Carbon ? $date : Carbon::parse($date, config('app.timezone'));
        if (! in_array($d->dayOfWeekIso, $this->workdays(), true)) {
            $day = $d->locale(app()->getLocale())->isoFormat('dddd');

            return __('la oficina no abre los :days', ['days' => str_ends_with($day, 's') ? $day : $day.'s']);
        }
        $holiday = ClosedDay::whereDate('date', $d->toDateString())->value('name');

        return $holiday ? __('la oficina está cerrada (:name)', ['name' => $holiday]) : null;
    }

    public function isOpen(string|Carbon $date): bool
    {
        return $this->closedReason($date) === null;
    }

    /** @return array<int> 1 = lunes … 7 = domingo */
    public function workdays(): array
    {
        return array_map('intval', (array) Setting::get('dias_laborables'));
    }

    /** Primer día abierto a partir de $from (incluido), buscando como mucho 60 días. */
    public function nextOpen(Carbon $from): Carbon
    {
        $d = $from->copy();
        for ($i = 0; $i < 60 && ! $this->isOpen($d); $i++) {
            $d->addDay();
        }

        return $d;
    }
}
