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
            ->subject('Restablecer tu contraseña')
            ->greeting('Hola '.$notifiable->username.',')
            ->line('Hemos recibido una solicitud para restablecer tu contraseña.')
            ->action('Restablecer contraseña', $url)
            ->line("El enlace caduca en $mins minutos y solo se puede usar una vez.")
            ->line('Tu doble factor seguirá activo: al entrar se te pedirá el código de la app.')
            ->line('Si no lo has solicitado, ignora este correo.')
            ->salutation('Reserva de puestos');
    }
}
