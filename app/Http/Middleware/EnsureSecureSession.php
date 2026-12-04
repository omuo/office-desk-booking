<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nada de la aplicación es accesible hasta completar, por este orden:
 * código de la app (si ya lo tiene) → cambio de contraseña obligatorio → alta del doble factor.
 */
class EnsureSecureSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }
        if ($user->hasTwoFactor() && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('2fa.challenge');
        }
        if ($user->must_change_password) {
            return redirect()->route('password.change');
        }
        if (! $user->hasTwoFactor()) {
            return redirect()->route('2fa.setup');
        }

        return $next($request);
    }
}
