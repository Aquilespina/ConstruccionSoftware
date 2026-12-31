<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Auth\ContrasenaController;
use App\Http\Controllers\Auth\LoginController;
Route::get('/', function () {
    return redirect()->route('login');
});

// Auth routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
// Recargar o abrir /logout a mano no debe mostrar un error
Route::get('/logout', fn () => redirect()->route('login'));

// Crear o recuperar la contraseña con un enlace
Route::prefix('contrasena')->group(function () {
    Route::get('/olvidada', [ContrasenaController::class, 'olvidada'])->name('password.request');
    Route::get('/restablecer/{token}', [ContrasenaController::class, 'formulario'])->name('password.reset');
    Route::middleware('throttle:contrasena')->group(function () {
        Route::post('/olvidada', [ContrasenaController::class, 'enviar'])->name('password.email');
        Route::post('/restablecer', [ContrasenaController::class, 'guardar'])->name('password.update');
    });
});

// Healthcheck simple (no toca la base de datos)
Route::get('/health', function () {
    return response()->view('health', [
        'app_name' => config('app.name'),
        'app_env' => config('app.env'),
        'app_url' => config('app.url'),
        'php_version' => PHP_VERSION,
        'laravel_version' => app()->version(),
    ]);
});

// Ping a la BD (solo si DB_PING=true en variables de entorno)
if (env('DB_PING', false)) {
    Route::get('/db-ping', function () {
        try {
            DB::select('select 1');
            return response('ok', 200);
        } catch (\Throwable $e) {
            return response('error: '.$e->getMessage(), 500);
        }
    });
}

// ─── Setup inicial: crea el usuario recepcionista ───────────────────────────
// Visita /setup/vetclinic2024 para generar el usuario.
// ELIMINA esta ruta del hosting una vez creado el usuario.
// Solo en local: el token y la contraseña son públicos en el repositorio.
if (app()->environment('local')) {
Route::get('/setup/{token}', function (string $token) {
    if ($token !== 'vetclinic2024') {
        abort(403);
    }

    $existe = \App\Models\User::where('correo_electronico', 'recep@vet.com')->first();

    if ($existe) {
        return response('<h2 style="font-family:sans-serif;color:#059669">&#10003; El usuario ya existe.<br><br>
            <b>Correo:</b> recep@vet.com<br>
            <b>Usuario:</b> Recepción<br>
            <small style="color:#6b7280">Inicia sesión con tu contraseña.</small></h2>', 200);
    }

    \App\Models\User::create([
        'correo_electronico' => 'recep@vet.com',
        'nombre_usuario'     => 'Recepción',
        'password'           => \Illuminate\Support\Facades\Hash::make('recep123'),
        'tipo_permiso'       => 'recepcionista',
        'estado'             => 'activo',
    ]);

    return response('<h2 style="font-family:sans-serif;color:#059669">&#10003; Usuario creado correctamente.<br><br>
        <b>Correo:</b> recep@vet.com<br>
        <b>Usuario:</b> Recepción<br>
        <b>Contraseña:</b> recep123<br>
        <b>Rol:</b> recepcionista<br><br>
        <b style="color:#dc2626">&#9888; Elimina esta ruta del hosting después de usarla.</b></h2>', 201);
})->name('setup');
}
// ────────────────────────────────────────────────────────────────────────────

// Dashboards por rol
Route::middleware(['auth', 'role:administrador'])->group(function () {
    Route::get('/admin', [\App\Http\Controllers\Admin\AdminController::class, 'index'])->name('admin.home');
    Route::prefix('admin')->name('admin.')->group(function () {
        require __DIR__.'/admin/index.php';
        require __DIR__.'/clinica/index.php';
    });
    Route::prefix('usuarios')->name('usuarios.')->group(function () {
        require __DIR__.'/usuarios/index.php';
    });
});

Route::middleware(['auth', 'role:medico'])->group(function () {
    Route::get('/medico', function () {
        return view('dash.medico');
    })->name('medico.home');
});
// Si entra el administrador, 'panel.admin' lo lleva a la misma sección dentro de /admin
Route::middleware(['auth', 'role:recepcionista,administrador', 'panel.admin'])->group(function () {
    Route::prefix('recepcion')->group(function () {
        // Dashboard principal
        Route::get('/', function () {
            return view('dash.recepcion.home');
        })->name('recepcion.home');

        // Búsqueda global
        Route::get('/buscar', [\App\Http\Controllers\Recepcion\BusquedaController::class, 'search'])
            ->name('recepcion.buscar');

        // Rutas para mascotas
        Route::prefix('mascotas')->name('mascotas.')->group(function () {
            require __DIR__.'/mascotas/index.php';
        });

        require __DIR__.'/clinica/index.php';
    });
     
    

});
