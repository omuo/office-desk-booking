<?php

namespace App\Console\Commands;

use App\Mail\FixedDesksReleasedMail;
use App\Models\Desk;
use App\Models\DeskRelease;
use App\Models\FloorPlan;
use App\Models\Setting;
use App\Services\Audit;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;

/**
 * A partir de la hora configurada (22:00 por defecto) de la víspera, cada puesto fijo que no tenga
 * ninguna reserva de su perfil para el día siguiente queda liberado ese día y se avisa al administrador.
 * Un fijo liberado solo lo puede reservar alguien de fuera del perfil si la pradera está llena en la
 * franja pedida (lo comprueba BookingService al reservar). Su perfil puede seguir reservándolo.
 * Se ejecuta cada 5 minutos y es idempotente.
 */
class ReleaseFixedDesks extends Command
{
    protected $signature = 'desks:release-fixed {--date= : Día a revisar (por defecto, mañana)} {--force : Ignora la hora configurada}';
    protected $description = 'Libera los puestos fijos sin reservar para el día siguiente';

    public function handle(): int
    {
        $tz = config('app.timezone');
        $now = Carbon::now($tz);
        [$h, $m] = array_map('intval', explode(':', Setting::get('liberacion_fijos_hora')));
        if (! $this->option('force') && $now->lt($now->copy()->setTime($h, $m))) {
            return self::SUCCESS;
        }
        $date = $this->option('date') ?: $now->copy()->addDay()->toDateString();
        $flag = "fijos-liberados:$date";
        if (! $this->option('force') && Cache::has($flag)) {
            return self::SUCCESS;
        }

        if (! app(\App\Services\OfficeCalendar::class)->isOpen($date)) {
            Cache::put($flag, true, now()->addDays(2));

            return self::SUCCESS;   // mañana no se abre: nada que liberar ni avisar
        }
        $released = [];
        $bookings = app(\App\Services\BookingService::class);
        $plan = FloorPlan::current();
        $desks = $plan ? Desk::active()->with('profile.department')->where('floor_plan_id', $plan->id)->where('type', Desk::FIXED)->get() : collect();
        foreach ($desks as $desk) {
            if ($bookings->profileHasBooking($desk, $date) || DeskRelease::where('desk_id', $desk->id)->whereDate('date', $date)->exists()) {
                continue;
            }
            DeskRelease::create(['desk_id' => $desk->id, 'date' => $date, 'notified_at' => now()]);
            $released[] = ['code' => $desk->code, 'label' => $desk->label];
        }
        if ($released) {
            Mail::to(Setting::get('correo_admin'))->queue(new FixedDesksReleasedMail($date, $released));
        }
        Audit::log('desks.fixed_released', null, null, ['date' => $date, 'desks' => array_column($released, 'code')]);
        Cache::put($flag, true, now()->addDays(2));
        $this->info(count($released)." puestos fijos liberados para $date.");

        return self::SUCCESS;
    }
}
