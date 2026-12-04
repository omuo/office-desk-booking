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
            ->subject(__('Nuevo inicio de sesión en Reserva de puestos'))
            ->greeting(__('Hola :name,', ['name' => $notifiable->username]))
            ->line(__('Se ha iniciado sesión en tu cuenta desde un dispositivo o navegador nuevo.'))
            ->line(__('Fecha: :date', ['date' => now()->format('d/m/Y H:i')]))
            ->line('IP: '.$this->ip)
            ->line(__('Navegador: :agent', ['agent' => \Illuminate\Support\Str::limit($this->userAgent, 120)]))
            ->line(__('Si no has sido tú, cambia tu contraseña y avisa al administrador.'))
            ->salutation(__('Reserva de puestos'));
    }
}
