<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Department extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'active'];
    protected $casts = ['active' => 'boolean'];

    protected static function booted(): void
    {
        static::saving(function (Department $d) {
            $d->code = strtoupper(trim($d->code));
            if (! preg_match(config('reservas.code_pattern'), $d->code)) {
                throw new InvalidArgumentException('El código de departamento debe tener de 2 a 6 letras o números.');
            }
        });
    }

    public function profiles(): HasMany { return $this->hasMany(Profile::class); }
    public function users(): HasMany { return $this->hasMany(User::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('active', true); }
}
