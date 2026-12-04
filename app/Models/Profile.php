<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Profile extends Model
{
    use HasFactory;

    /** Colores de franja: distintos entre sí y de los colores de estado (verde, rojo, ámbar, azul marino, gris). */
    public const PALETTE = [
        '#7C3AED' => 'Violeta', '#C026D3' => 'Fucsia', '#DB2777' => 'Rosa', '#2563EB' => 'Azul',
        '#0891B2' => 'Cian', '#8B5A2B' => 'Marrón', '#4338CA' => 'Índigo', '#475569' => 'Pizarra',
    ];

    protected $fillable = ['department_id', 'code', 'name', 'color', 'active'];
    protected $casts = ['active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (Profile $p) {
            $p->code = strtoupper(trim($p->code));
            $p->color = $p->color ? strtoupper($p->color) : null;
            if ($p->color && ! array_key_exists($p->color, self::PALETTE)) {
                throw new InvalidArgumentException('Color de perfil no válido.');
            }
            if (! preg_match(config('reservas.code_pattern'), $p->code)) {
                throw new InvalidArgumentException('El código de perfil debe tener de 2 a 6 letras o números.');
            }
        });
    }

    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function desks(): HasMany { return $this->hasMany(Desk::class); }

    public function users(): HasMany { return $this->hasMany(User::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('active', true); }

    /** Color de la franja: el elegido o, si no hay, uno de la paleta según el id. */
    public function getColorHexAttribute(): string
    {
        $keys = array_keys(self::PALETTE);

        return $this->color ?: $keys[($this->id ?? 0) % count($keys)];
    }

    /** Primer color de la paleta que no usa ningún otro perfil (para proponerlo al crear). */
    public static function nextColor(): string
    {
        $used = static::whereNotNull('color')->pluck('color')->all();
        foreach (array_keys(self::PALETTE) as $c) {
            if (! in_array($c, $used, true)) {
                return $c;
            }
        }

        return array_key_first(self::PALETTE);
    }

    /** Etiqueta del puesto fijo en reposo, p. ej. PRO-BBDD. Se calcula, no se guarda. */
    public function getLabelAttribute(): string
    {
        return $this->department->code.'-'.$this->code;
    }
}
