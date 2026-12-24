<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Mascota\MascotaController;

Route::get('/', [MascotaController::class, 'index'])->name('index');
Route::post('/', [MascotaController::class, 'store'])->name('store');
Route::get('/buscar', [MascotaController::class, 'buscar'])->name('buscar');
Route::get('/exportar/excel', [MascotaController::class, 'export'])->name('export');

Route::prefix('{id_mascota}')->whereNumber('id_mascota')->group(function() {
    Route::get('', [MascotaController::class, 'show'])->name('show');
    Route::put('', [MascotaController::class, 'update'])->name('update');
    Route::delete('', [MascotaController::class, 'destroy'])->name('destroy');
});