<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Carbon;

/**
 * Genera el .ics (RFC 5545) de una reserva. REQUEST la añade al calendario y CANCEL
 * (mismo UID, secuencia mayor) la elimina en Outlook, Google Calendar o Apple Calendar.
 */
class IcsBuilder
{
    public function build(Booking $b, string $method = 'REQUEST'): string
    {
        $b->loadMissing('desk', 'user.department');
        $tz = config('app.timezone');
        $start = Carbon::parse($b->date->toDateString(), $tz)->setTime($b->start_hour, 0)->utc();
        $end = Carbon::parse($b->date->toDateString(), $tz)->setTime($b->end_hour, 0)->utc();
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'reservas.local';
        $from = config('mail.from.address');
        $cancel = $method === 'CANCEL';

        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Reserva de puestos//ES', 'CALSCALE:GREGORIAN', "METHOD:$method",
            'BEGIN:VEVENT',
            "UID:booking-{$b->id}@$host",
            'SEQUENCE:'.($cancel ? 1 : 0),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start->format('Ymd\THis\Z'),
            'DTEND:'.$end->format('Ymd\THis\Z'),
            'SUMMARY:'.$this->esc(($cancel ? __('CANCELADA').': ' : '').__('Puesto :code (:label)', ['code' => $b->desk->code, 'label' => $b->user->desk_label])),
            'LOCATION:'.$this->esc(__('Oficina · Puesto :code', ['code' => $b->desk->code])),
            'DESCRIPTION:'.$this->esc(__('Reserva del puesto :code de :hours. Recuerda hacer check-in con el QR de la mesa en la primera hora.', ['code' => $b->desk->code, 'hours' => $b->hours])),
            "ORGANIZER;CN=Reserva de puestos:mailto:$from",
            ...($b->user->email ? ["ATTENDEE;CN={$b->user->username};ROLE=REQ-PARTICIPANT;PARTSTAT=ACCEPTED:mailto:{$b->user->email}"] : []),
            'STATUS:'.($cancel ? 'CANCELLED' : 'CONFIRMED'),
            'TRANSP:OPAQUE',
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", array_map([$this, 'fold'], $lines))."\r\n";
    }

    private function esc(string $v): string
    {
        return str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], $v);
    }

    /** Líneas de más de 75 octetos se pliegan (requisito del estándar). */
    private function fold(string $line): string
    {
        $out = '';
        while (strlen($line) > 75) {
            $cut = 75;
            while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                $cut--;   // no partir un carácter UTF-8
            }
            $out .= substr($line, 0, $cut)."\r\n ";
            $line = substr($line, $cut);
        }

        return $out.$line;
    }
}
