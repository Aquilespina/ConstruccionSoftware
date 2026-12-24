<?php

use App\Http\Controllers\Profesional\ProfesionalController;
use App\Http\Controllers\Recepcion\ExpedienteController;
use App\Models\Mascota\Mascota;
use App\Models\Profesional;
use App\Support\Clinica;
use Illuminate\Support\Facades\Route;

// Secciones de la clínica. Se registran dos veces con los mismos controladores:
// en /recepcion y en /admin (con el prefijo de nombre «admin.»).

// Rutas para propietarios
Route::prefix('propietarios')->name('propietarios.')->group(function () {
    require __DIR__.'/../propietarios/index.php';
});

// Rutas para profesionales
Route::prefix('profesionales')->name('profesionales.')->group(function () {
    Route::get('/', [ProfesionalController::class, 'index'])->name('index');

    require __DIR__.'/../profesionales/index.php';
});
// Rutas para citas
Route::prefix('citas')->name('citas.')->group(function () {
    require __DIR__.'/../citas/index.php';
});

Route::get('/expedientes', [ExpedienteController::class, 'index'])
    ->name('recepcion.expedientes');
Route::get('/expedientes/{id}', [ExpedienteController::class, 'show'])
    ->whereNumber('id')
    ->name('recepcion.expedientes.show');

Route::get('/recetas', function () {
    $medicos = Profesional::orderBy('nombre')->get(['rfc as id', 'nombre', 'especialidad', 'activo']);
    $mascotas = Mascota::with('propietario')
        ->orderBy('nombre')
        ->get(['id_mascota as id', 'nombre', 'especie', 'id_propietario']);
    $clinica = Clinica::datos();
    $datosClinica = implode(' · ', array_filter([$clinica['nombre'], Clinica::contacto($clinica)]));

    return view('dash.recepcion.recetas', compact('medicos', 'mascotas', 'datosClinica'));
})->name('recepcion.recetas');

// Rutas para honorarios
Route::prefix('honorarios')->name('honorarios.')->group(function () {
    require __DIR__.'/../honorarios/index.php';
});

// Rutas para hospitalizaciones
Route::prefix('hospitalizaciones')->name('hospitalizaciones.')->group(function () {
    require __DIR__.'/../hospitalizaciones/index.php';
});
