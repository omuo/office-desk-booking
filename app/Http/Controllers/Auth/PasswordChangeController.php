<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PasswordChangeController extends Controller
{
    public function show(Request $request)
    {
        if ($r = $this->guard($request)) return $r;

        return view('auth.change-password', ['forced' => $request->user()->must_change_password]);
    }

    public function update(Request $request)
    {
        if ($r = $this->guard($request)) return $r;

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(12)->letters()->mixedCase()->numbers()],
        ]);

        $request->user()->forceFill(['password' => $request->input('password'), 'must_change_password' => false])->save();

        Audit::log('auth.password_changed', $request->user());

        return redirect()->route('home')->with('status', __('Contraseña actualizada.'));
    }

    private function guard(Request $request)
    {
        $u = $request->user();
        if ($u->hasTwoFactor() && ! $request->session()->get('2fa_passed')) {
            return redirect()->route('2fa.challenge');
        }

        return null;
    }
}
