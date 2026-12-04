<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/**
 * Envío de avisos a un usuario. Si no tiene correo, no se le envía nada; el correo administrativo
 * recibe igualmente su copia (como destinatario único, para no duplicarla).
 */
class UserMail
{
    public static function queue(User $user, Mailable $mail): void
    {
        if ($user->email) {
            Mail::to($user)->queue($mail);

            return;
        }
        if ($admin = Setting::get('correo_admin')) {
            $mail->ccAdmin = false;
            Mail::to($admin)->queue($mail);
        }
    }
}
