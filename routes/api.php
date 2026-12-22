<?php

use App\Http\Controllers\Api\SolicitudController;
use App\Http\Controllers\Api\UnidadController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:unidades')->group(function (): void {
    Route::get('/unidades', [UnidadController::class, 'index']);
    Route::post('/unidades', [UnidadController::class, 'store']);
    Route::put('/unidades/{unidad}', [UnidadController::class, 'update']);
    Route::patch('/unidades/{unidad}/estado', [UnidadController::class, 'updateEstado']);
});

Route::middleware('throttle:solicitudes')->group(function (): void {
    Route::get('/solicitudes', [SolicitudController::class, 'index']);
    Route::post('/solicitudes', [SolicitudController::class, 'store']);
    Route::get('/solicitudes/{solicitud}', [SolicitudController::class, 'show']);
    Route::patch('/solicitudes/{solicitud}/estado', [SolicitudController::class, 'updateEstado']);
});
