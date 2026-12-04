<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email', 'max:150']]);
        Audit::log('auth.password_reset_requested', null, null, ['email' => Str::lower($request->input('email'))]);
        Password::sendResetLink(['email' => Str::lower($request->input('email')), 'active' => true]);

        // Misma respuesta exista o no la cuenta.
        return back()->with('status', __('Si el correo corresponde a una cuenta, recibirás un enlace para restablecer la contraseña.'));
    }

    public function edit(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(12)->letters()->mixedCase()->numbers()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'must_change_password' => false, 'remember_token' => Str::random(60)])->save();
                Audit::log('auth.password_reset', $user, user: $user);
                DB::table('sessions')->where('user_id', $user->id)->delete(); // cierra otras sesiones abiertas
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            Audit::log('auth.password_reset_failed', null, null, ['email' => Str::lower($request->input('email'))], 'fail');
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', __('Contraseña restablecida. Inicia sesión; se te pedirá el código de la app.'))
            : back()->withErrors(['email' => __('El enlace no es válido o ha caducado. Solicita uno nuevo.')]);
    }
}
