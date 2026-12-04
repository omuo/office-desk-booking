<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use InvalidArgumentException;

class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    protected $fillable = ['username', 'email', 'password', 'role', 'department_id', 'profile_id', 'active', 'must_change_password'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** Idioma de sus correos y de la interfaz · Language for their emails and UI. */
    public function preferredLocale(): string
    {
        return $this->locale ?: config('app.locale');
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'department_id' => 'integer',
            'profile_id' => 'integer',
            'active' => 'boolean',
            'must_change_password' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (User $u) {
            $u->username = strtolower(trim($u->username));
            $u->email = filled($u->email) ? strtolower(trim($u->email)) : null;

            if (! in_array($u->role, [self::ROLE_ADMIN, self::ROLE_USER], true)) {
                throw new InvalidArgumentException('Rol no válido.');
            }
            if ($u->role === self::ROLE_USER && ! $u->department_id) {
                throw new InvalidArgumentException('Un usuario debe pertenecer a un departamento.');
            }
            // Un usuario tiene como máximo un perfil, y debe ser de su mismo departamento.
            if ($u->profile_id && (int) Profile::find($u->profile_id)?->department_id !== (int) $u->department_id) {
                throw new InvalidArgumentException('El perfil debe pertenecer al departamento del usuario.');
            }
        });
    }

    public function department(): BelongsTo { return $this->belongsTo(Department::class); }
    public function profile(): BelongsTo { return $this->belongsTo(Profile::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('active', true); }

    public function devices(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(UserDevice::class); }

    public function hasTwoFactor(): bool { return $this->two_factor_confirmed_at !== null; }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function isAdmin(): bool { return $this->role === self::ROLE_ADMIN; }

    /** Etiqueta cuando ocupa un puesto, p. ej. PRO-mruiz. Se calcula, no se guarda. */
    public function getDeskLabelAttribute(): ?string
    {
        return $this->department ? $this->department->code.'-'.$this->username : null;
    }
}
