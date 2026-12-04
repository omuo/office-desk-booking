<?php

namespace App\Mail;

use App\Models\Booking;
use App\Models\Setting;
use App\Services\IcsBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Confirmación o cancelación de reserva, con .ics y copia al correo administrativo. Se envía por cola. */
class BookingMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Copia al correo administrativo (se desactiva cuando el propio aviso va al administrador). */
    public bool $ccAdmin = true;

    public function __construct(public Booking $booking, public string $kind = 'confirmed') {}

    public function envelope(): Envelope
    {
        $b = $this->booking->loadMissing('desk');
        $subject = ['cancelled' => __('Reserva cancelada'), 'released' => __('Reserva liberada por falta de check-in')][$this->kind] ?? __('Reserva confirmada');
        $subject = __(':title: puesto :code · :date :hours', ['title' => $subject, 'code' => $b->desk->code, 'date' => $b->date->format('d/m/Y'), 'hours' => $b->hours]);

        return new Envelope(subject: $subject, cc: $this->ccAdmin ? [new Address(Setting::get('correo_admin'))] : []);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.booking', with: ['b' => $this->booking->loadMissing('desk', 'user.department'), 'kind' => $this->kind]);
    }

    public function attachments(): array
    {
        $method = in_array($this->kind, ['cancelled', 'released'], true) ? 'CANCEL' : 'REQUEST';

        return [Attachment::fromData(fn () => app(IcsBuilder::class)->build($this->booking, $method), 'reserva.ics')
            ->withMime("text/calendar; charset=UTF-8; method=$method")];
    }
}
