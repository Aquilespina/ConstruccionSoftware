<?php

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('usuario', function (Blueprint $t) {
        $t->id('id_usuario');
        $t->string('correo_electronico')->unique();
        $t->string('nombre_usuario');
        $t->string('password');
        $t->string('tipo_permiso');
        $t->boolean('estado')->default(true);
        $t->rememberToken();
        $t->timestamps();
    });
    Schema::create('mascota', function (Blueprint $t) {
        $t->id('id_mascota');
        $t->string('nombre');
        $t->boolean('estado')->default(true);
    });
    Schema::create('profesional', function (Blueprint $t) {
        $t->string('rfc')->primary();
        $t->string('nombre');
        $t->boolean('activo')->default(true);
    });
    Schema::create('cita', function (Blueprint $t) {
        $t->id('id_cita');
        $t->integer('id_mascota');
        $t->string('rfc_profesional');
        $t->string('tipo_cita')->nullable();
        $t->date('fecha');
        $t->time('horario');
        $t->string('estado');
    });
    Schema::create('honorario', function (Blueprint $t) {
        $t->id('id_honorario');
        $t->decimal('saldo_pendiente')->nullable();
    });
    Schema::create('pago_honorario', function (Blueprint $t) {
        $t->id('id_pago');
        $t->decimal('monto');
        $t->timestamp('fecha_pago');
    });
    Schema::create('hospitalizacion', function (Blueprint $t) {
        $t->id('id_hospitalizacion');
        $t->string('estado');
    });

    $this->admin = crearUsuario('admin', 'administrador');
    $this->recepcion = crearUsuario('recepcion', 'recepcionista');
});

function crearUsuario(string $nombre, string $rol): User
{
    return User::create([
        'correo_electronico' => "$nombre@example.com",
        'nombre_usuario' => $nombre,
        'password' => 'clave-original',
        'tipo_permiso' => $rol,
        'estado' => 'activo',
    ]);
}

function datosUsuario(array $cambios = []): array
{
    return $cambios + [
        'correo_electronico' => 'recepcion@example.com',
        'nombre_usuario' => 'recepcion',
        'tipo_permiso' => 'recepcionista',
        'estado' => 'activo',
    ];
}

test('el administrador crea usuarios que pueden iniciar sesión', function () {
    $this->actingAs($this->admin)->postJson('/usuarios', datosUsuario([
        'correo_electronico' => 'nuevo@example.com',
        'nombre_usuario' => 'nuevo',
        'password' => 'clave-nueva',
        'password_confirmation' => 'clave-nueva',
    ]))->assertCreated()->assertJsonMissingPath('usuario.password');

    $nuevo = User::firstWhere('correo_electronico', 'nuevo@example.com');
    expect($nuevo->created_at)->not->toBeNull()
        ->and(Hash::check('clave-nueva', $nuevo->password))->toBeTrue();
});

test('editar sin contraseña conserva la actual y con contraseña la cambia', function () {
    $url = "/usuarios/{$this->recepcion->id_usuario}";

    // El formulario envía los campos vacíos y su propio correo
    $this->actingAs($this->admin)->postJson($url, datosUsuario([
        '_method' => 'PUT', 'nombre_usuario' => 'Recepción', 'password' => '', 'password_confirmation' => '',
    ]))->assertOk();
    $usuario = $this->recepcion->fresh();
    expect($usuario->nombre_usuario)->toBe('Recepción')
        ->and(Hash::check('clave-original', $usuario->password))->toBeTrue();

    $this->putJson($url, datosUsuario(['password' => 'otra-clave', 'password_confirmation' => 'distinta']))
        ->assertJsonValidationErrors('password');
    $this->putJson($url, datosUsuario(['password' => 'otra-clave', 'password_confirmation' => 'otra-clave']))->assertOk();
    expect(Hash::check('otra-clave', $usuario->fresh()->password))->toBeTrue();
});

test('no se puede repetir el correo de otro usuario', function () {
    $this->actingAs($this->admin)
        ->putJson("/usuarios/{$this->recepcion->id_usuario}", datosUsuario(['correo_electronico' => 'admin@example.com']))
        ->assertJsonValidationErrors('correo_electronico');
});

test('un usuario desactivado pierde el acceso y puede reactivarse', function () {
    $url = "/usuarios/{$this->recepcion->id_usuario}/estado";
    $this->actingAs($this->admin)->patchJson($url, ['estado' => 'inactivo'])->assertOk();
    expect(User::count())->toBe(2);

    $this->actingAs($this->recepcion->fresh())->get('/recepcion')->assertRedirect(route('login'));
    $this->actingAs($this->recepcion->fresh())->getJson('/api/citas')->assertUnauthorized();
    $this->post('/login', ['correo_electronico' => 'recepcion@example.com', 'password' => 'clave-original'])
        ->assertSessionHasErrors('correo_electronico');

    $this->actingAs($this->admin)->patchJson($url, ['estado' => 'activo'])->assertOk();
    $this->actingAs($this->recepcion->fresh())->get('/recepcion')->assertOk();
});

test('quien administra no puede quitarse su propio acceso', function () {
    $url = "/usuarios/{$this->admin->id_usuario}";
    $propios = ['correo_electronico' => 'admin@example.com', 'nombre_usuario' => 'admin'];

    $this->actingAs($this->admin)->patchJson("$url/estado", ['estado' => 'inactivo'])->assertUnprocessable();
    $this->putJson($url, datosUsuario($propios))->assertUnprocessable();
    $this->putJson($url, datosUsuario($propios + ['tipo_permiso' => 'administrador']))->assertOk();
});

test('el administrador entra a todas las pantallas de recepción', function () {
    $this->actingAs($this->admin)->get('/recepcion')->assertOk()->assertSee('Panel de administración');
    $this->actingAs($this->recepcion)->get('/recepcion')->assertOk()->assertDontSee('Panel de administración');

    $rutas = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'recepcion'));
    expect($rutas)->not->toBeEmpty();
    foreach ($rutas as $ruta) {
        expect($ruta->gatherMiddleware())->toContain('role:recepcionista,administrador');
    }
});

test('recepción no entra al panel ni gestiona usuarios', function () {
    $this->actingAs($this->recepcion)->get('/admin')->assertForbidden();
    $this->getJson('/usuarios')->assertForbidden();
    $this->patchJson("/usuarios/{$this->admin->id_usuario}/estado", ['estado' => 'inactivo'])->assertForbidden();
});

test('Inicio muestra cifras reales con la hora de la clínica', function () {
    // 31 de marzo a las 22:00 en Ciudad de México, ya 1 de abril en UTC
    $this->travelTo('2026-04-01 04:00:00');

    DB::table('mascota')->insert([
        ['id_mascota' => 1, 'nombre' => 'Firulais', 'estado' => 1],
        ['id_mascota' => 2, 'nombre' => 'Michi', 'estado' => 0],
    ]);
    DB::table('profesional')->insert(['rfc' => 'RFC1', 'nombre' => 'Dra. Prueba', 'activo' => 1]);
    $cita = ['id_mascota' => 1, 'rfc_profesional' => 'RFC1', 'tipo_cita' => 'Consulta', 'horario' => '23:00:00'];
    DB::table('cita')->insert([
        $cita + ['fecha' => '2026-03-31', 'estado' => 'Programada'],
        $cita + ['fecha' => '2026-03-10', 'estado' => 'Programada'],
        $cita + ['fecha' => '2026-03-11', 'estado' => 'Cancelada'],
        $cita + ['fecha' => '2026-04-02', 'estado' => 'Programada'],
    ]);
    DB::table('pago_honorario')->insert([
        ['monto' => 1000.50, 'fecha_pago' => '2026-04-01 03:00:00'], // marzo en la clínica
        ['monto' => 200, 'fecha_pago' => '2026-03-01 05:00:00'],     // febrero en la clínica
    ]);
    DB::table('honorario')->insert([['saldo_pendiente' => 350], ['saldo_pendiente' => 0]]);
    DB::table('hospitalizacion')->insert([['estado' => 'Internado'], ['estado' => 'Alta']]);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertViewHas('totales', ['usuarios' => 2, 'mascotas' => 1, 'profesionales' => 1, 'ingresos' => 1000.5, 'citas' => 2])
        ->assertViewHas('alertas', ['honorarios' => 1, 'saldo' => 350.0, 'citasAtrasadas' => 1, 'hospitalizados' => 1])
        ->assertSee('$1,000.50')->assertSee('Firulais')->assertSee('02/04/2026')
        ->assertDontSee('maria.rodriguez@email.com');
});
