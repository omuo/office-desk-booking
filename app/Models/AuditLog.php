<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Registro de auditoría: solo se añaden filas, nunca se modifican. */
class AuditLog extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['old_values' => \App\Casts\UnicodeJson::class, 'new_values' => \App\Casts\UnicodeJson::class];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('El registro de auditoría no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El registro de auditoría no se puede borrar (solo la purga por retención).'));
    }
}
