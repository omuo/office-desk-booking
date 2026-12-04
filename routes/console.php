<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auditoría: CSV del día anterior, verificación de la cadena y purga por retención.
\Illuminate\Support\Facades\Schedule::command('audit:export')->dailyAt('00:30')->timezone('Europe/Madrid');
\Illuminate\Support\Facades\Schedule::command('audit:verify')->dailyAt('00:40')->timezone('Europe/Madrid');
\Illuminate\Support\Facades\Schedule::command('audit:purge')->dailyAt('00:50')->timezone('Europe/Madrid');

// Pre-reservas caducadas fuera (cada minuto).
\Illuminate\Support\Facades\Schedule::call(fn () => app(\App\Services\BookingService::class)->purgeExpiredHolds())->everyMinute()->name("purgar-prereservas");

// Cola de correos: sin procesos permanentes (instalación con cron), el programador la vacía cada minuto.
// Con Docker hay un contenedor dedicado a la cola y esto se desactiva (QUEUE_IN_SCHEDULER=false).
if (config('reservas.queue_in_scheduler')) {
    \Illuminate\Support\Facades\Schedule::command("queue:work --stop-when-empty --max-time=50 --tries=3")->everyMinute()->withoutOverlapping();
}

// Reservas sin check-in pasado el margen: se liberan (cada minuto).
\Illuminate\Support\Facades\Schedule::call(fn () => app(\App\Services\CheckIn::class)->releaseNoShows())->everyMinute()->name("liberar-sin-checkin")->withoutOverlapping();

// Víspera, desde la hora configurada (22:00): fijos sin reservas de su perfil → liberados (desbordamiento de la pradera).
\Illuminate\Support\Facades\Schedule::command("desks:release-fixed")->everyFiveMinutes()->withoutOverlapping();
