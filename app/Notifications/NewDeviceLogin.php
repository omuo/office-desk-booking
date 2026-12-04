<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewDeviceLogin extends Notification
{
    use Queueable;

    public function __construct(public string $ip, public string $userAgent) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nuevo inicio de sesión en Reserva de puestos')
            ->greeting('Hola '.$notifiable->username.',')
            ->line('Se ha iniciado sesión en tu cuenta desde un dispositivo o navegador nuevo.')
            ->line('Fecha: '.now()->format('d/m/Y H:i'))
            ->line('IP: '.$this->ip)
            ->line('Navegador: '.\Illuminate\Support\Str::limit($this->userAgent, 120))
            ->line('Si no has sido tú, cambia tu contraseña y avisa al administrador.')
            ->salutation('Reserva de puestos');
    }
}
