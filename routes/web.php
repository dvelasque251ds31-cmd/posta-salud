<?php

use App\Http\Controllers\CitaController;
use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PersonalMedicoController;
use App\Http\Controllers\SesionController;
use App\Http\Controllers\UsuarioController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])
        ->name('login');
    Route::post('/login', [SesionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('inicio'))->name('inicio');
    Route::post('/logout', [SesionController::class, 'destroy'])
        ->name('logout');

    // Solo administrador
    Route::middleware('rol:administrador')->group(function () {
        Route::resource('usuarios', UsuarioController::class)
            ->parameters(['usuarios' => 'usuario'])
            ->except(['show']);

        Route::resource('pacientes', PacienteController::class)
            ->only(['destroy']);

        Route::resource('personal-medico', PersonalMedicoController::class)
            ->parameters(['personal-medico' => 'personalMedico'])
            ->except(['destroy']);

        Route::patch('personal-medico/{personalMedico}/estado',
            [PersonalMedicoController::class, 'cambiarEstado'])
            ->name('personal-medico.estado');
    });

    // Administrador y recepción
    Route::middleware('rol:administrador,recepcion')->group(function () {
        Route::resource('pacientes', PacienteController::class)
            ->only(['create', 'store', 'edit', 'update']);

        Route::get('citas/disponibilidad', [CitaController::class, 'disponibilidad'])
            ->name('citas.disponibilidad');
        Route::get('citas/crear', [CitaController::class, 'create'])
            ->name('citas.create');
        Route::post('citas', [CitaController::class, 'store'])
            ->name('citas.store');
        Route::get('citas/{cita}/editar', [CitaController::class, 'edit'])
            ->name('citas.edit');
        Route::put('citas/{cita}', [CitaController::class, 'update'])
            ->name('citas.update');
        Route::patch('citas/{cita}/estado', [CitaController::class, 'cambiarEstado'])
            ->name('citas.estado');
    });

    // Cualquier usuario con sesión (va al final)
    Route::resource('pacientes', PacienteController::class)
        ->only(['index', 'show']);

    Route::get('citas', [CitaController::class, 'index'])
        ->middleware('rol:administrador,recepcion,personal_medico')
        ->name('citas.index');

    Route::get('citas/{cita}', [CitaController::class, 'show'])
        ->middleware('rol:administrador,recepcion,personal_medico')
        ->name('citas.show');
});