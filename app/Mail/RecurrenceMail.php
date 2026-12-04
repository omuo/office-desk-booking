<?php

namespace App\Mail;

use App\Models\Recurrence;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Un único resumen por serie (no un correo por cada día). */
class RecurrenceMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Copia al correo administrativo (se desactiva cuando el propio aviso va al administrador). */
    public bool $ccAdmin = true;

    public function __construct(public Recurrence $rec, public string $kind, public int $count, public array $skipped = []) {}

    public function envelope(): Envelope
    {
        $this->rec->loadMissing('desk');
        $t = $this->kind === 'cancelled' ? __('Serie cancelada') : __('Reserva recurrente creada');

        return new Envelope(subject: __(':title: puesto :code', ['title' => $t, 'code' => $this->rec->desk->code]), cc: $this->ccAdmin ? [new Address(Setting::get('correo_admin'))] : []);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.recurrence', with: ['r' => $this->rec->loadMissing('desk', 'user.department')]);
    }
}
