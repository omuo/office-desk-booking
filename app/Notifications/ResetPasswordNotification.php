<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public string $token) {}

    public function via(object $notifiable): array { return ['mail']; }

    public function toMail(object $notifiable): MailMessage
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);
        $mins = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject(__('Restablecer tu contraseña'))
            ->greeting(__('Hola :name,', ['name' => $notifiable->username]))
            ->line(__('Hemos recibido una solicitud para restablecer tu contraseña.'))
            ->action(__('Restablecer contraseña'), $url)
            ->line(__('El enlace caduca en :n minutos y solo se puede usar una vez.', ['n' => $mins]))
            ->line(__('Tu doble factor seguirá activo: al entrar se te pedirá el código de la app.'))
            ->line(__('Si no lo has solicitado, ignora este correo.'))
            ->salutation(__('Reserva de puestos'));
    }
}
