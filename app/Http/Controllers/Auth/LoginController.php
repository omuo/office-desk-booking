<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'max:200'],
        ]);
        $username = Str::lower(trim($data['username']));

        // Bloqueo progresivo: 5 fallos/minuto por usuario+IP y 10 fallos/hora por usuario.
        $short = 'login:'.$username.'|'.$request->ip();
        $long = 'login-h:'.$username;
        if (RateLimiter::tooManyAttempts($short, 5) || RateLimiter::tooManyAttempts($long, 10)) {
            Audit::log('auth.lockout', result: 'fail', username: $username);
            $mins = (int) ceil(max(RateLimiter::availableIn($short), RateLimiter::availableIn($long)) / 60);
            throw ValidationException::withMessages(['username' => __('Demasiados intentos fallidos. Inténtalo de nuevo en :n minuto(s).', ['n' => $mins])]);
        }

        // Tiempo de respuesta constante para no revelar si el usuario existe.
        $ok = (new Timebox)->call(fn ($tb) => Auth::attempt(
            ['username' => $username, 'password' => $data['password'], 'active' => true]
        ), 400_000);

        if (! $ok) {
            Audit::log('auth.login_failed', result: 'fail', username: $username);
            RateLimiter::hit($short, 60);
            RateLimiter::hit($long, 3600);
            throw ValidationException::withMessages(['username' => __('Usuario o contraseña incorrectos.')]);
        }

        RateLimiter::clear($short);
        RateLimiter::clear($long);
        $request->session()->regenerate();
        $request->session()->put('2fa_passed', false);
        Audit::log('auth.password_ok');

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request)
    {
        Audit::log('auth.logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('Has cerrado la sesión.'));
    }
}
