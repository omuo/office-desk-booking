<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** Doble factor por app (TOTP, RFC 6238), compatible con Microsoft/Google Authenticator. */
class TwoFactor
{
    public const ISSUER = 'Reserva de puestos';

    public function __construct(private Google2FA $g2fa = new Google2FA()) {}

    public function generateSecret(): string
    {
        return $this->g2fa->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $url = $this->g2fa->getQRCodeUrl(self::ISSUER, $user->username, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd()));

        return $writer->writeString($url);
    }

    /**
     * Verifica un código. Acepta ±30 s de desfase y rechaza reutilizar un código
     * ya usado (protección frente a repetición). Devuelve el timestep aceptado o null.
     */
    public function verify(string $secret, string $code, ?int $lastTimestep = null): ?int
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return null;
        }
        $ts = $this->g2fa->verifyKeyNewer($secret, $code, $lastTimestep, 1);

        return $ts === false ? null : ($ts === true ? $this->g2fa->getTimestamp() : (int) $ts);
    }

    /** @return array{0: array<string>, 1: array<string>} [códigos en claro, hashes a guardar] */
    public function generateRecoveryCodes(int $n = 8): array
    {
        $plain = collect(range(1, $n))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();

        return [$plain, array_map(fn ($c) => hash('sha256', $c), $plain)];
    }

    /** Consume un código de recuperación (un solo uso). */
    public function useRecoveryCode(User $user, string $code): bool
    {
        $hash = hash('sha256', Str::upper(trim($code)));
        $codes = $user->two_factor_recovery_codes ?? [];
        $idx = array_search($hash, $codes, true);
        if ($idx === false) {
            return false;
        }
        unset($codes[$idx]);
        $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

        return true;
    }
}
