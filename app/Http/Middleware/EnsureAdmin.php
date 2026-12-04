<?php

namespace App\Http\Middleware;

use App\Services\Audit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Solo administradores. El panel caduca antes (15 min sin actividad) que el resto de la aplicación. */
class EnsureAdmin
{
    public const IDLE_SECONDS = 900;

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $last = $request->session()->get('admin_seen');
        if ($last && time() - $last > self::IDLE_SECONDS) {
            Audit::log('auth.admin_timeout');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', __('La sesión de administración ha caducado por inactividad.'));
        }
        $request->session()->put('admin_seen', time());

        return $next($request);
    }
}
