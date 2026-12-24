<?php

use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\FinanzasController;
use App\Http\Controllers\Admin\InventarioController;
use App\Http\Controllers\Admin\RegistroMascotasController;
use App\Http\Controllers\Admin\ReporteController;
use Illuminate\Support\Facades\Route;

Route::get('/mascotas', [RegistroMascotasController::class, 'index'])->name('mascotas');

Route::get('/finanzas', [FinanzasController::class, 'index'])->name('finanzas');
Route::post('/finanzas', [FinanzasController::class, 'store']);
Route::delete('/finanzas/{id}', [FinanzasController::class, 'destroy'])->whereNumber('id');

Route::get('/inventario', [InventarioController::class, 'index'])->name('inventario');
Route::post('/inventario', [InventarioController::class, 'store']);
Route::put('/inventario/{id}', [InventarioController::class, 'update'])->whereNumber('id');
Route::patch('/inventario/{id}/stock', [InventarioController::class, 'ajustarStock'])->whereNumber('id');
Route::patch('/inventario/{id}/estado', [InventarioController::class, 'cambiarEstado'])->whereNumber('id');

Route::put('/configuracion', [ConfiguracionController::class, 'update'])->name('configuracion');

Route::get('/reportes/{reporte}', [ReporteController::class, 'descargar'])
    ->whereIn('reporte', ['consultas', 'procedimientos', 'financiero', 'medicos', 'inventario', 'usuarios', 'mascotas'])
    ->name('reportes');
