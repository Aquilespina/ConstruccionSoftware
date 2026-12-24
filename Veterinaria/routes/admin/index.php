<?php

use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\FinanzasController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\RegistroMascotasController;
use App\Http\Controllers\Admin\ReporteController;
use App\Http\Controllers\Mascota\MascotaController;
use Illuminate\Support\Facades\Route;

// Misma lógica que recepción, sin salir del panel
Route::prefix('mascotas')->group(function () {
    Route::get('/', [RegistroMascotasController::class, 'index'])->name('mascotas');
    Route::post('/', [MascotaController::class, 'store']);
    Route::get('/{id}', [MascotaController::class, 'show'])->whereNumber('id');
    Route::put('/{id}', [MascotaController::class, 'update'])->whereNumber('id');
    Route::delete('/{id}', [MascotaController::class, 'destroy'])->whereNumber('id');
});

Route::get('/finanzas', [FinanzasController::class, 'index'])->name('finanzas');
Route::post('/finanzas', [FinanzasController::class, 'store']);
Route::delete('/finanzas/{id}', [FinanzasController::class, 'destroy'])->whereNumber('id');

Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario');
Route::post('/inventario', [InventarioController::class, 'store']);
Route::put('/inventario/{id}', [InventarioController::class, 'update'])->whereNumber('id');
Route::patch('/inventario/{id}/stock', [InventarioController::class, 'ajustarStock'])->whereNumber('id');
Route::patch('/inventario/{id}/estado', [InventarioController::class, 'cambiarEstado'])->whereNumber('id');

Route::put('/configuracion', [ConfiguracionController::class, 'update'])->name('configuracion');

Route::get('/reportes/resumen', [ReporteController::class, 'resumen'])->name('reportes.resumen');
Route::get('/reportes/{reporte}', [ReporteController::class, 'descargar'])
    ->whereIn('reporte', ['consultas', 'procedimientos', 'financiero', 'medicos', 'inventario', 'usuarios', 'mascotas'])
    ->name('reportes');
