<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idioma de la interfaz · Interface language.
 * Orden: elección guardada en la sesión → preferencia del usuario → cookie → idioma del navegador → APP_LOCALE.
 */
class SetLocale
{
    public const SUPPORTED = ['es', 'en'];
    public const COOKIE = 'rp_lang';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = collect([
            $request->hasSession() ? $request->session()->get('locale') : null,
            $request->user()?->locale,
            $request->cookie(self::COOKIE),
            $request->getPreferredLanguage(self::SUPPORTED) && $request->headers->has('Accept-Language')
                ? $request->getPreferredLanguage(self::SUPPORTED) : null,
        ])->first(fn ($l) => is_string($l) && in_array($l, self::SUPPORTED, true)) ?? config('app.locale');

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
