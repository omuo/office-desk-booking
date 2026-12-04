<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\NewDeviceLogin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/** Reconoce el navegador mediante una cookie y avisa por correo si es nuevo. */
class DeviceGuard
{
    public const COOKIE = 'rp_device';

    public function register(User $user, Request $request): void
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || strlen($token) !== 40) {
            $token = Str::random(40);
        }
        Cookie::queue(Cookie::make(self::COOKIE, $token, 60 * 24 * 365 * 2, null, null, null, true, false, 'lax'));

        $hash = hash('sha256', $token);
        $known = $user->devices()->where('token_hash', $hash)->first();
        $firstEver = ! $user->devices()->exists();

        $device = $known ?? $user->devices()->make(['token_hash' => $hash]);
        $device->fill([
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'last_ip' => $request->ip(),
            'last_seen_at' => now(),
        ])->save();

        if (! $known && ! $firstEver) {
            Audit::log('auth.new_device', $user, null, ['ip' => $request->ip()]);
            if ($user->email) {   // sin correo no se le avisa
                $user->notify(new NewDeviceLogin($request->ip(), (string) $request->userAgent()));
            }
        }
    }
}
