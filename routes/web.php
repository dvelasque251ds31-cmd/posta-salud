<?php

use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PersonalMedicoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsuarioController;

Route::resource('usuarios', UsuarioController::class)
    ->parameters(['usuarios' => 'usuario'])
    ->except(['show']);
    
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
    });

    // Cualquier usuario con sesión (va al final)
    Route::resource('pacientes', PacienteController::class)
        ->only(['index', 'show']);
});