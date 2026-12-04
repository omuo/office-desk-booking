<?php

/*
| Valores por defecto de los parámetros de negocio. Se pueden sobrescribir
| desde el panel de administración (tabla settings) sin tocar código.
*/
return [
    'defaults' => [
        'horario_inicio'          => 7,      // hora de inicio reservable
        'horario_fin'             => 15,     // hora de fin reservable
        'antelacion_meses'        => 3,      // antelación máxima de reserva
        'prereserva_minutos'      => 3,      // bloqueo temporal mientras se confirma
        'checkin_minutos'         => 60,     // margen para hacer check-in
        'liberacion_fijos_hora'   => '22:00',// el día anterior: fijos sin reservas del perfil pasan a desbordamiento
        'correo_admin'            => 'reservas@example.com',
        'retencion_reservas_meses'=> 6,
        'retencion_auditoria_meses'=> 12,
        'dias_laborables'         => [1, 2, 3, 4, 5], // lunes a viernes
    ],
    // Vaciar la cola de correos desde el programador (false si hay un worker dedicado, como en Docker)
    'queue_in_scheduler' => (bool) env('QUEUE_IN_SCHEDULER', true),

    'audit_export_path' => env('AUDIT_EXPORT_PATH', storage_path('app/audit')),
    'audit_csv_delimiter' => env('AUDIT_CSV_DELIMITER', ';'), // ; para Excel en español
    'code_pattern' => '/^[A-Z0-9]{2,6}$/',
];
