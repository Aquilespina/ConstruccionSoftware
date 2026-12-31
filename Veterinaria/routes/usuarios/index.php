<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Usuario\UsuarioController;

Route::get('/', [UsuarioController::class, 'index'])->name('index');
Route::post('/', [UsuarioController::class, 'store'])->name('store');

Route::prefix('{id_usuario}')->whereNumber('id_usuario')->group(function () {
    Route::get('', [UsuarioController::class, 'show'])->name('show');
    Route::put('', [UsuarioController::class, 'update'])->name('update');
    Route::patch('/estado', [UsuarioController::class, 'cambiarEstado'])->name('cambiarEstado');
    Route::post('/enlace-contrasena', [UsuarioController::class, 'enlaceContrasena'])->name('enlaceContrasena');
});
