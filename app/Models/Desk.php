<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use InvalidArgumentException;

class Desk extends Model
{
    public const FIXED = 'fijo';
    public const PRADERA = 'pradera';   // antes "general"

    /** Código del puesto: 1 a 3 cifras de columna y, opcionalmente, letras de fila (1A, 13C, 045). */
    public const CODE_PATTERN = '/^[0-9]{1,3}[A-Z]{0,2}$|^[A-Z][A-Z0-9]{0,5}$/';

    protected $fillable = ['floor_plan_id', 'code', 'name', 'type', 'profile_id', 'pos_x', 'pos_y', 'width', 'height', 'active'];
    protected $casts = ['active' => 'boolean', 'pos_x' => 'float', 'pos_y' => 'float', 'width' => 'float', 'height' => 'float',
        'number' => 'integer', 'profile_id' => 'integer'];
    protected $hidden = ['qr_token'];
    protected $attributes = ['active' => true, 'type' => 'pradera', 'pos_x' => 50, 'pos_y' => 50, 'width' => 3.4, 'height' => 10];

    protected static function booted(): void
    {
        static::creating(fn (Desk $d) => $d->qr_token ??= Str::random(32));
        static::saving(function (Desk $d) {
            $d->name = $d->name ? strtoupper(trim($d->name)) : null;
            $d->code = strtoupper(trim((string) $d->code));
            if (! preg_match(self::CODE_PATTERN, $d->code)) {
                throw new InvalidArgumentException('El código del puesto debe ser como 1A, 13C o 045.');
            }
            $d->number = self::sortKey($d->code);
            if ($d->type === self::PRADERA) {
                $d->profile_id = null;
            } elseif ($d->type === self::FIXED && ! $d->profile_id) {
                throw new InvalidArgumentException('Un puesto fijo debe tener un perfil.');
            } elseif (! in_array($d->type, [self::FIXED, self::PRADERA], true)) {
                throw new InvalidArgumentException('Tipo de puesto no válido.');
            }
            $d->pos_x = max(0, min(100, (float) $d->pos_x));
            $d->pos_y = max(0, min(100, (float) $d->pos_y));
            $d->width = max(0.5, min(30, (float) $d->width));
            $d->height = max(0.5, min(30, (float) $d->height));
        });
    }

    public function floorPlan(): BelongsTo { return $this->belongsTo(FloorPlan::class); }
    public function profile(): BelongsTo { return $this->belongsTo(Profile::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }
    public function holds(): HasMany { return $this->hasMany(BookingHold::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('active', true); }

    public function isFixed(): bool { return $this->type === self::FIXED; }

    public function isPradera(): bool { return $this->type === self::PRADERA; }

    /** Nombre del tipo para mostrar. */
    public function getTypeNameAttribute(): string { return $this->isFixed() ? __('Fijo') : __('Pradera'); }

    /**
     * Clave de orden natural: columna × 100 + fila (1A=101, 2A=201, 13C=1303). Los códigos que no siguen
     * ese esquema van al final. Se guarda en "number" para ordenar y filtrar por columnas.
     */
    public static function sortKey(string $code): int
    {
        if (preg_match('/^([0-9]{1,3})([A-Z]{0,2})$/', $code, $m)) {
            $row = $m[2] === '' ? 0 : array_sum(array_map(fn ($c) => ord($c) - 64, str_split($m[2])));

            return min(65000, (int) $m[1] * 100 + $row);
        }

        return 65000;
    }

    /** Columna del código (1 para 1A), o null si no sigue el esquema columna + fila. */
    public function getColumnAttribute(): ?int
    {
        return preg_match('/^([0-9]{1,3})/', $this->code, $m) ? (int) $m[1] : null;
    }

    /** Texto que acompaña al código: nombre lógico, perfil del fijo (PRO-BBDD) o "Pradera". */
    public function getLabelAttribute(): string
    {
        if ($this->name) {
            return $this->name;
        }

        return $this->isFixed() && $this->profile ? $this->profile->label : __('Pradera');
    }

    /** ¿Puede este usuario reservarlo en condiciones normales (sin liberación)? */
    public function reservableBy(User $user): bool
    {
        return $this->active && (! $this->isFixed() || $this->profile_id === $user->profile_id);
    }
}
