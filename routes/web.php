<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

/* Invitados */
Route::get('/idioma/{locale}', \App\Http\Controllers\LocaleController::class)->name('locale');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/recuperar', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/recuperar', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/restablecer/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/restablecer', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

/* Autenticado con contraseña, pendiente de completar pasos de seguridad */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/verificacion', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/verificacion', [TwoFactorController::class, 'verify'])->middleware('throttle:20,1');
    Route::get('/doble-factor', [TwoFactorController::class, 'setup'])->name('2fa.setup');
    Route::post('/doble-factor', [TwoFactorController::class, 'confirm'])->middleware('throttle:20,1');
    Route::get('/doble-factor/codigos', [TwoFactorController::class, 'recovery'])->name('2fa.recovery');
    Route::get('/contrasena', [PasswordChangeController::class, 'show'])->name('password.change');
    Route::post('/contrasena', [PasswordChangeController::class, 'update'])->middleware('throttle:10,1');
});

/* Aplicación: sesión completa (contraseña + doble factor) */
Route::middleware(['auth', 'secure'])->group(function () {
    Route::get('/', [\App\Http\Controllers\BookingController::class, 'index'])->name('home');
    Route::view('/cuenta', 'account')->name('account');
    Route::view('/escanear', 'scan')->name('scan');
    Route::get('/disponibilidad', [\App\Http\Controllers\BookingController::class, 'availability'])->name('booking.availability');
    Route::post('/reservas/pre', [\App\Http\Controllers\BookingController::class, 'hold'])->middleware('throttle:30,1')->name('booking.hold');
    Route::get('/reservas/confirmar/{token}', [\App\Http\Controllers\BookingController::class, 'confirmForm'])->name('booking.confirm');
    Route::post('/reservas/confirmar/{token}', [\App\Http\Controllers\BookingController::class, 'confirm']);
    Route::get('/p/{token}', [\App\Http\Controllers\DeskScanController::class, 'show'])->where('token', '[A-Za-z0-9]{32}')->name('desk.scan');
    Route::post('/p/{token}/checkin', [\App\Http\Controllers\DeskScanController::class, 'checkIn'])->middleware('throttle:20,1')->name('desk.checkin');
    Route::post('/p/{token}/reservar', [\App\Http\Controllers\DeskScanController::class, 'quickBook'])->middleware('throttle:20,1')->name('desk.quick');
    Route::get('/reservas/recurrente', [\App\Http\Controllers\RecurrenceController::class, 'create'])->name('recurrences.create');
    Route::post('/reservas/recurrente', [\App\Http\Controllers\RecurrenceController::class, 'store'])->middleware('throttle:10,1')->name('recurrences.store');
    Route::post('/reservas/recurrente/{recurrence}/cancelar', [\App\Http\Controllers\RecurrenceController::class, 'cancel'])->name('recurrences.cancel');
    Route::get('/mis-reservas', [\App\Http\Controllers\MyBookingsController::class, 'index'])->name('bookings.mine');
    Route::post('/mis-reservas/{booking}/cancelar', [\App\Http\Controllers\MyBookingsController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/reservas/cancelar-pre/{token}', [\App\Http\Controllers\BookingController::class, 'cancelHold'])->name('booking.hold.cancel');
    Route::get('/plano/{plan}/imagen', [\App\Http\Controllers\Admin\FloorPlanController::class, 'image'])->name('plan.image');
});

/* Panel de administración */
Route::middleware(['auth', 'secure', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/usuarios')->name('index');
    Route::resource('usuarios', \App\Http\Controllers\Admin\UserController::class)->except(['show', 'destroy'])->parameters(['usuarios' => 'user'])->names('users');
    Route::post('usuarios/{user}/contrasena', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('users.reset-password');
    Route::post('usuarios/{user}/doble-factor', [\App\Http\Controllers\Admin\UserController::class, 'resetTwoFactor'])->name('users.reset-2fa');
    Route::resource('departamentos', \App\Http\Controllers\Admin\DepartmentController::class)->except(['show'])->parameters(['departamentos' => 'department'])->names('departments');
    Route::resource('perfiles', \App\Http\Controllers\Admin\ProfileController::class)->except(['show'])->parameters(['perfiles' => 'profile'])->names('profiles');
    Route::get('plano', [\App\Http\Controllers\Admin\FloorPlanController::class, 'edit'])->name('plan');
    Route::post('plano/imagen', [\App\Http\Controllers\Admin\FloorPlanController::class, 'updateImage'])->name('plan.upload');
    Route::post('plano/puestos', [\App\Http\Controllers\Admin\DeskController::class, 'store'])->name('desks.store');
    Route::post('plano/puestos/importar', [\App\Http\Controllers\Admin\FloorPlanController::class, 'importDesks'])->name('desks.import');
    Route::put('plano/puestos/{desk}', [\App\Http\Controllers\Admin\DeskController::class, 'update'])->name('desks.update');
    Route::patch('plano/puestos/{desk}/posicion', [\App\Http\Controllers\Admin\DeskController::class, 'move'])->name('desks.move');
    Route::delete('plano/puestos/{desk}', [\App\Http\Controllers\Admin\DeskController::class, 'destroy'])->name('desks.destroy');
    Route::get('plano/etiquetas', [\App\Http\Controllers\Admin\LabelController::class, 'index'])->name('labels');
    Route::post('plano/puestos/{desk}/qr', [\App\Http\Controllers\Admin\LabelController::class, 'regenerate'])->name('desks.qr');
    Route::get('calendario', [\App\Http\Controllers\Admin\CalendarController::class, 'index'])->name('calendar');
    Route::post('calendario', [\App\Http\Controllers\Admin\CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('calendario/{closedDay}', [\App\Http\Controllers\Admin\CalendarController::class, 'destroy'])->name('calendar.destroy');
    Route::get('parametros', [\App\Http\Controllers\Admin\SettingController::class, 'edit'])->name('settings');
    Route::put('parametros', [\App\Http\Controllers\Admin\SettingController::class, 'update']);
    Route::get('auditoria', [\App\Http\Controllers\Admin\AuditController::class, 'index'])->name('audit');
    Route::get('auditoria/exportar', [\App\Http\Controllers\Admin\AuditController::class, 'export'])->name('audit.export');
    Route::post('auditoria/verificar', [\App\Http\Controllers\Admin\AuditController::class, 'verify'])->name('audit.verify');
});
