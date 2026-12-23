<?php

use App\Http\Controllers\Api\AsignacionController;
use App\Http\Controllers\Api\ResponsableController;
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
    Route::patch('/solicitudes/{solicitud}/responsable', [SolicitudController::class, 'updateResponsable']);
});

Route::middleware('throttle:asignaciones')->group(function (): void {
    Route::get('/asignaciones', [AsignacionController::class, 'index']);
    Route::get('/solicitudes/{solicitud}/asignaciones', [AsignacionController::class, 'porSolicitud']);
});

Route::middleware('throttle:responsables')->group(function (): void {
    Route::get('/responsables', [ResponsableController::class, 'index']);
    Route::post('/responsables', [ResponsableController::class, 'store']);
    Route::patch('/responsables/{responsable}/estado', [ResponsableController::class, 'updateEstado']);
});
