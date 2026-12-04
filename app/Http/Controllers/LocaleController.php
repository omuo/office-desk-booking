<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Cambia el idioma de la interfaz · Switches the interface language. */
class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale)
    {
        abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);

        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();
        Cookie::queue(Cookie::make(SetLocale::COOKIE, $locale, 60 * 24 * 365, null, null, null, true, false, 'lax'));

        return back();
    }
}
