<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('/unidades', 'Unidades')->name('unidades');
Route::inertia('/solicitudes', 'Solicitudes')->name('solicitudes');
Route::inertia('/responsables', 'Responsables')->name('responsables');
Route::inertia('/historial', 'Historial')->name('historial');
Route::get('/solicitudes/{solicitud}', function (string $solicitud) {
    return Inertia::render('Solicitudes', [
        'solicitudId' => $solicitud,
    ]);
})->name('solicitudes.show');
