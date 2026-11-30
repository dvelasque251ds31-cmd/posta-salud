<?php

use App\Http\Controllers\PacienteController;
use App\Http\Controllers\PersonalMedicoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

// Solo para quien NO ha iniciado sesión
Route::middleware('guest')->group(function () {
    Route::get('/login', [SesionController::class, 'create'])
        ->name('login');
    Route::post('/login', [SesionController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

// Solo para quien SÍ inició sesión
Route::middleware('auth')->group(function () {
    Route::get('/', fn () => view('inicio'))->name('inicio');
    Route::post('/logout', [SesionController::class, 'destroy'])
        ->name('logout');

    Route::resource('pacientes', PacienteController::class);

    Route::resource('personal-medico', PersonalMedicoController::class)
        ->parameters(['personal-medico' => 'personalMedico'])
        ->except(['destroy']);

    Route::patch('personal-medico/{personalMedico}/estado',
        [PersonalMedicoController::class, 'cambiarEstado'])
        ->name('personal-medico.estado');
});