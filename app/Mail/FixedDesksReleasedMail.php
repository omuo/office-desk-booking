<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class FixedDesksReleasedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param array<int, array{code: string, label: string}> $desks */
    public function __construct(public string $date, public array $desks) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('Puestos fijos sin reservar el :date: liberados (:n)', ['date' => Carbon::parse($this->date)->format('d/m/Y'), 'n' => count($this->desks)]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.fixed-released');
    }
}
