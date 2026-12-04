<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Audit;
use App\Services\DeviceGuard;
use App\Services\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactor $tfa, private DeviceGuard $devices) {}

    /* ---------- Alta del doble factor (primera vez) ---------- */

    public function setup(Request $request)
    {
        $u = $request->user();
        if ($u->hasTwoFactor()) return redirect()->route('home');
        if ($u->must_change_password) return redirect()->route('password.change');

        $secret = $request->session()->get('tfa_setup_secret') ?? $this->tfa->generateSecret();
        $request->session()->put('tfa_setup_secret', $secret);

        return view('auth.2fa-setup', [
            'qr' => $this->tfa->qrSvg($u, $secret),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function confirm(Request $request)
    {
        $u = $request->user();
        if ($u->hasTwoFactor()) return redirect()->route('home');
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $this->throttle('tfa-setup:'.$u->id);

        $secret = $request->session()->get('tfa_setup_secret');
        $ts = $secret ? $this->tfa->verify($secret, $request->input('code')) : null;
        if ($ts === null) {
            Audit::log('auth.2fa_setup_failed', result: 'fail');
            RateLimiter::hit('tfa-setup:'.$u->id, 60);
            throw ValidationException::withMessages(['code' => __('El código no es correcto. Comprueba la hora del móvil y vuelve a intentarlo.')]);
        }

        [$plain, $hashes] = $this->tfa->generateRecoveryCodes();
        $u->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $hashes,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_timestep' => $ts,
            'last_login_at' => now(),
        ])->save();

        Audit::log('auth.2fa_enabled', $u);
        $request->session()->forget('tfa_setup_secret');
        $request->session()->regenerate();
        $request->session()->put('2fa_passed', true);
        $this->devices->register($u, $request);

        return redirect()->route('2fa.recovery')->with('recovery_codes', $plain);
    }

    public function recovery(Request $request)
    {
        $codes = $request->session()->get('recovery_codes');
        if (! $codes) return redirect()->route('home');

        return view('auth.2fa-recovery', ['codes' => $codes]);
    }

    /* ---------- Desafío en cada inicio de sesión ---------- */

    public function challenge(Request $request)
    {
        $u = $request->user();
        if (! $u->hasTwoFactor() || $request->session()->get('2fa_passed')) return redirect()->route('home');

        return view('auth.2fa-challenge');
    }

    public function verify(Request $request)
    {
        $u = $request->user();
        if (! $u->hasTwoFactor() || $request->session()->get('2fa_passed')) return redirect()->route('home');
        $request->validate(['code' => ['nullable', 'string', 'max:10'], 'recovery_code' => ['nullable', 'string', 'max:20']]);
        $key = 'tfa:'.$u->id;
        $this->throttle($key);

        $ok = false;
        if ($request->filled('code')) {
            $ts = $this->tfa->verify($u->two_factor_secret, $request->input('code'), $u->two_factor_last_timestep);
            if ($ts !== null) {
                $u->forceFill(['two_factor_last_timestep' => $ts])->save();
                $ok = true;
            }
        } elseif ($request->filled('recovery_code')) {
            $ok = $this->tfa->useRecoveryCode($u, $request->input('recovery_code'));
        }

        if (! $ok) {
            Audit::log('auth.2fa_failed', result: 'fail');
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['code' => __('Código no válido.')]);
        }

        RateLimiter::clear($key);
        $method = $request->filled('recovery_code') ? 'recovery_code' : 'app';
        Audit::log($method === 'app' ? 'auth.login' : 'auth.login_recovery_code', null, null, ['method' => $method]);
        $request->session()->regenerate();
        $request->session()->put('2fa_passed', true);
        $u->forceFill(['last_login_at' => now()])->save();
        $this->devices->register($u, $request);

        $left = count($u->two_factor_recovery_codes ?? []);
        $redirect = redirect()->intended(route('home'));

        return $request->filled('recovery_code')
            ? $redirect->with('warning', __('Has usado un código de recuperación. Te quedan :n.', ['n' => $left]))
            : $redirect;
    }

    private function throttle(string $key): void
    {
        if (RateLimiter::tooManyAttempts($key, 5)) {
            Audit::log('auth.2fa_lockout', result: 'fail');
            $s = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['code' => __('Demasiados intentos. Espera :n segundos.', ['n' => $s])]);
        }
    }
}
