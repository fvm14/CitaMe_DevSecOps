<?php

use App\Http\Controllers\Admin\ChartController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\SpecialtyController;
use App\Http\Controllers\Api\HorarioController as ApiHorarioController;
use App\Http\Controllers\Api\SpecialtyController as ApiSpecialtyController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Doctor\HorarioController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas web de CitaMe
|--------------------------------------------------------------------------
| Cambios de seguridad respecto al original:
| - Los controladores se importan con su namespace real (Admin, Doctor).
|   El original usaba "admin\" y "doctor\" en minuscula y fallaba en Linux.
| - Todas las rutas autenticadas pasan por "two_factor", que exige el
|   segundo factor a administradores y medicos.
| - Las rutas de citas usan Policies (ver AppointmentController) y limites
|   de frecuencia para frenar la enumeracion de citas.
*/

Route::get('/', function () {
    return view('auth.login');
});

Auth::routes(['verify' => false]);

// Segundo factor (TOTP). Solo requiere sesion iniciada.
Route::middleware('auth')->prefix('2fa')->name('2fa.')->group(function () {
    Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
    Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
    Route::get('/challenge', [TwoFactorController::class, 'challenge'])->name('challenge');
    Route::post('/verify', [TwoFactorController::class, 'verify'])
        ->middleware('throttle:5,1')
        ->name('verify');
});

Route::middleware(['auth', 'two_factor'])->group(function () {

    Route::get('/home', [HomeController::class, 'index'])->name('home');

    // Administrador
    Route::middleware('admin')->group(function () {
        Route::get('/especialidades', [SpecialtyController::class, 'index']);
        Route::get('/especialidades/create', [SpecialtyController::class, 'create']);
        Route::get('/especialidades/{specialty}/edit', [SpecialtyController::class, 'edit']);
        Route::post('/especialidades', [SpecialtyController::class, 'sendData']);
        Route::put('/especialidades/{specialty}', [SpecialtyController::class, 'update']);
        Route::delete('/especialidades/{specialty}', [SpecialtyController::class, 'destroy']);

        Route::resource('medicos', DoctorController::class);
        Route::resource('pacientes', PatientController::class);

        Route::get('/reportes/citas/line', [ChartController::class, 'appointments']);
        Route::get('/reportes/doctors/column', [ChartController::class, 'doctors']);
        Route::get('/reportes/doctors/column/data', [ChartController::class, 'doctorsJason']);
    });

    // Medicos
    Route::middleware('doctor')->group(function () {
        Route::get('/horario', [HorarioController::class, 'edit']);
        Route::post('/horario', [HorarioController::class, 'store']);
    });

    // Citas (todos los roles; la autorizacion fina la hace AppointmentPolicy)
    Route::get('/reservarcitas/create', [AppointmentController::class, 'create']);
    Route::post('/reservarcitas', [AppointmentController::class, 'store']);

    Route::middleware('throttle:appointments')->group(function () {
        Route::get('/miscitas', [AppointmentController::class, 'index']);
        Route::get('/miscitas/{appointments}', [AppointmentController::class, 'show']);
        Route::post('/miscitas/{appointments}/cancel', [AppointmentController::class, 'cancel']);
        Route::post('/miscitas/{appointments}/confirm', [AppointmentController::class, 'confirm']);
        Route::get('/miscitas/{appointments}/cancel', [AppointmentController::class, 'formCancel']);
    });

    // Endpoints JSON usados por el formulario de reserva
    Route::middleware('throttle:ajax')->group(function () {
        Route::get('/especialidades/{specialty}/medicos', [ApiSpecialtyController::class, 'doctors']);
        Route::get('/horario/horas', [ApiHorarioController::class, 'hours']);
    });
});
