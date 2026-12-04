<?php

namespace App\Observers;

use App\Services\Audit;
use Illuminate\Database\Eloquent\Model;

/** Registra en la auditoría cualquier alta, cambio o baja de los modelos de administración. */
class AuditableObserver
{
    /** Cambios que no aportan a la auditoría (se registran como eventos propios o son ruido). */
    private const IGNORE = ['last_login_at', 'updated_at', 'created_at'];

    public function created(Model $m): void
    {
        Audit::log($this->name($m).'.created', $m, null, $m->getAttributes());
    }

    public function updated(Model $m): void
    {
        $changes = collect($m->getChanges())->except(array_merge(self::IGNORE, Audit::SENSITIVE));
        if ($changes->isEmpty()) {
            return;
        }
        $old = collect($m->getOriginal())->only($changes->keys())->all();
        Audit::log($this->name($m).'.updated', $m, $old, $changes->all());
    }

    public function deleted(Model $m): void
    {
        Audit::log($this->name($m).'.deleted', $m, $m->getAttributes(), null);
    }

    private function name(Model $m): string
    {
        return strtolower(class_basename($m));
    }
}
