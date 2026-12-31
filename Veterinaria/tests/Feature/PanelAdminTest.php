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
        $t->integer('id_propietario')->nullable();
        $t->string('nombre');
        $t->string('raza')->nullable();
        $t->string('especie')->nullable();
        $t->integer('años')->nullable();
        $t->decimal('peso')->nullable();
        $t->string('sexo')->nullable();
        $t->text('historial_medico')->nullable();
        $t->timestamp('fecha_registro')->useCurrent();
        $t->tinyInteger('estado')->default(1);
    });
    Schema::create('propietario', function (Blueprint $t) {
        $t->id('id_propietario');
        $t->string('nombre');
        $t->string('telefono')->nullable();
        $t->string('correo_electronico')->nullable();
        $t->text('direccion')->nullable();
        $t->timestamp('fecha_registro')->useCurrent();
        $t->boolean('estado')->default(true);
        $t->timestamps();
    });
    Schema::create('receta', function (Blueprint $t) {
        $t->id('id_receta');
        $t->integer('id_mascota');
        $t->integer('id_cita')->nullable();
        $t->string('medicamento')->nullable();
        $t->string('tipo_medicamento')->nullable();
        $t->string('dosis')->nullable();
        $t->text('indicaciones')->nullable();
        $t->date('proxima_cita')->nullable();
        $t->timestamp('fecha')->useCurrent();
        $t->timestamps();
    });
    Schema::create('profesional', function (Blueprint $t) {
        $t->string('rfc')->primary();
        $t->string('nombre');
        $t->string('correo')->nullable();
        $t->string('especialidad')->nullable();
        $t->string('turno')->nullable();
        $t->boolean('activo')->default(true);
        $t->timestamps();
    });
    Schema::create('cita', function (Blueprint $t) {
        $t->id('id_cita');
        $t->integer('id_mascota');
        $t->string('rfc_profesional');
        $t->string('tipo_cita')->nullable();
        $t->string('tipo_servicio')->nullable();
        $t->decimal('tarifa')->nullable();
        $t->decimal('peso_mascota')->nullable();
        $t->text('diagnostico')->nullable();
        $t->text('observaciones')->nullable();
        $t->date('fecha');
        $t->time('horario');
        $t->string('estado');
        $t->timestamps();
    });
    Schema::create('honorario', function (Blueprint $t) {
        $t->id('id_honorario');
        $t->integer('id_mascota')->nullable();
        $t->integer('id_hospitalizacion')->nullable();
        $t->date('fecha_ingreso')->nullable();
        $t->date('fecha_corte')->nullable();
        $t->decimal('subtotal')->nullable();
        $t->decimal('total_pagado')->default(0);
        $t->decimal('saldo_pendiente')->nullable();
        $t->string('estado')->default('Pendiente');
        $t->timestamps();
    });
    Schema::create('detalle_honorario', function (Blueprint $t) {
        $t->id('id_detalle');
        $t->integer('id_honorario');
        $t->string('concepto');
        $t->integer('cantidad')->default(1);
        $t->decimal('precio_unitario')->nullable();
        $t->decimal('importe')->nullable();
        $t->timestamp('fecha_pago')->nullable();
        $t->decimal('monto_pagado')->nullable();
        $t->string('tipo_pago')->nullable();
        $t->timestamps();
    });
    Schema::create('pago_honorario', function (Blueprint $t) {
        $t->id('id_pago');
        $t->integer('id_honorario')->nullable();
        $t->decimal('monto');
        $t->timestamp('fecha_pago');
        $t->string('metodo_pago')->nullable();
        $t->text('observaciones')->nullable();
    });
    Schema::create('hospitalizacion', function (Blueprint $t) {
        $t->id('id_hospitalizacion');
        $t->integer('id_mascota')->nullable();
        $t->timestamp('fecha_ingreso')->nullable();
        $t->timestamp('fecha_egreso')->nullable();
        $t->string('estado');
        $t->text('observaciones')->nullable();
        $t->timestamps();
    });

    // La misma migración que se ejecuta al desplegar; repetirla no debe fallar
    foreach (glob(database_path('migrations/panel/*.php')) as $archivo) {
        $migracion = require $archivo;
        $migracion->up();
        $migracion->up();
    }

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

test('una cuenta de administrador no se puede desactivar', function () {
    $otro = User::create(datosUsuario([
        'correo_electronico' => 'otro@example.com', 'nombre_usuario' => 'otro',
        'password' => 'clave-original', 'tipo_permiso' => 'administrador',
    ]));
    $url = "/usuarios/{$otro->id_usuario}";
    $datos = ['correo_electronico' => 'otro@example.com', 'nombre_usuario' => 'otro', 'estado' => 'inactivo'];

    $this->actingAs($this->admin)->patchJson("$url/estado", ['estado' => 'inactivo'])->assertJsonValidationErrors('estado');
    $this->putJson($url, datosUsuario($datos + ['tipo_permiso' => 'administrador']))->assertJsonValidationErrors('estado');
    expect($otro->fresh()->estado)->toBe('activo');

    // Al dejar de ser administrador, sí se puede
    $this->putJson($url, datosUsuario($datos + ['tipo_permiso' => 'recepcionista']))->assertOk();
    expect($otro->fresh()->estado)->toBe('inactivo');
});

test('el menú del administrador nunca sale de su panel', function () {
    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('Recepción</div>', false)->getContent();
    preg_match_all('/<a class="nav-item[^>]*href="([^"]+)"/s', $html, $enlaces);
    expect($enlaces[1])->toHaveCount(14);

    foreach ($enlaces[1] as $enlace) {
        expect(parse_url($enlace, PHP_URL_PATH))->toStartWith('/admin');
        $this->get(strtok($enlace, '#'))->assertOk()
            ->assertSee('Administración</div>', false)
            ->assertSee('data-target="usuarios"', false);
    }
});

test('las páginas de recepción llevan al administrador a su panel', function (string $origen, string $destino) {
    $this->actingAs($this->admin)->get($origen)->assertRedirect($destino);
    $this->actingAs($this->recepcion)->get($origen)->assertOk()->assertDontSee('data-target', false);
    $this->get(strtok($destino, '?#'))->assertForbidden();
})->with([
    ['/recepcion', '/admin'],
    ['/recepcion/propietarios?estado=1', '/admin/propietarios?estado=1'],
    ['/recepcion/mascotas?q=Rocky', '/admin?q=Rocky#mascotas'],
    ['/recepcion/citas', '/admin/citas'],
]);

test('cada ruta de la clínica existe en recepción y en el panel, con su permiso y su método', function () {
    $rutas = collect(Route::getRoutes());
    $deRecepcion = $rutas->filter(fn ($r) => str_starts_with($r->uri(), 'recepcion'));
    expect($deRecepcion)->not->toBeEmpty();
    foreach ($deRecepcion as $ruta) {
        expect($ruta->gatherMiddleware())->toContain('role:recepcionista,administrador', 'panel.admin');
    }
    foreach ($rutas->filter(fn ($r) => str_starts_with($r->uri(), 'admin')) as $ruta) {
        expect($ruta->gatherMiddleware())->toContain('role:administrador');
    }
    foreach ($rutas as $ruta) {
        [$clase, $metodo] = explode('@', $ruta->getActionName()) + [1 => '__invoke'];
        if (str_starts_with($clase, 'App\\')) {
            expect(method_exists($clase, $metodo))->toBeTrue("$clase@$metodo no existe");
        }
    }
});

test('no se elimina un propietario con mascotas', function () {
    DB::table('propietario')->insert([['id_propietario' => 1, 'nombre' => 'Con mascota'], ['id_propietario' => 2, 'nombre' => 'Sin mascota']]);
    DB::table('mascota')->insert(['id_propietario' => 1, 'nombre' => 'Rocky']);

    $this->actingAs($this->admin)->deleteJson('/admin/propietarios/1')->assertConflict();
    $this->deleteJson('/admin/propietarios/2')->assertOk();
    expect(DB::table('propietario')->pluck('id_propietario')->all())->toBe([1]);
});

test('recepción no ve ni alcanza nada del administrador', function () {
    $this->actingAs($this->recepcion);
    foreach (['/recepcion', '/recepcion/propietarios', '/recepcion/citas'] as $pagina) {
        $this->get($pagina)->assertOk()->assertSee('rol-recepcion')->assertDontSee('rol-admin')
            ->assertDontSee('>Usuarios<', false)->assertDontSee('>Finanzas<', false)
            ->assertDontSee('>Inventario<', false)->assertDontSee('>Configuración<', false);
    }

    $privadas = collect(Route::getRoutes())->filter(fn ($r) => preg_match('#^(admin|usuarios|api/usuarios)(/|$)#', $r->uri()));
    expect($privadas->count())->toBeGreaterThan(50);
    foreach ($privadas as $ruta) {
        $url = '/'.preg_replace('/\{\w+\??\}/', '1', str_replace('{reporte}', 'consultas', $ruta->uri()));
        $this->json($ruta->methods()[0], $url)->assertForbidden();
    }
});

test('Inicio muestra cifras reales con la hora de la clínica', function () {
    // En UTC ya es 1 de abril; en la clínica siguen a 31 de marzo
    $this->travelTo(Carbon\Carbon::parse('2026-04-01 04:00:00', 'UTC'));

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
        ['monto' => 1000.50, 'fecha_pago' => '2026-03-31 21:00:00'],
        ['monto' => 200, 'fecha_pago' => '2026-02-28 23:00:00'],
    ]);
    DB::table('honorario')->insert([['saldo_pendiente' => 350], ['saldo_pendiente' => 0]]);
    DB::table('hospitalizacion')->insert([['estado' => 'Internado'], ['estado' => 'Alta']]);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertViewHas('totales', ['usuarios' => 2, 'mascotas' => 1, 'profesionales' => 1, 'ingresos' => 1000.5, 'citas' => 2])
        ->assertViewHas('alertas', ['honorarios' => 1, 'saldo' => 350.0, 'citasAtrasadas' => 1, 'hospitalizados' => 1, 'stockBajo' => 0])
        ->assertSee('$1,000.50')->assertSee('Firulais')->assertSee('02/04/2026')
        ->assertDontSee('maria.rodriguez@email.com');
});

test('el administrador ve quién registró cada mascota', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño Prueba']);
    DB::table('mascota')->insert(['id_propietario' => 1, 'nombre' => 'Antigua']);

    $this->actingAs($this->recepcion)->postJson('/api/mascotas', [
        'nombre' => 'Rocky', 'especie' => 'perro', 'raza' => 'Labrador', 'estado' => 'activo', 'id_propietario' => 1,
        'registrado_por' => $this->admin->id_usuario, // no se puede suplantar a otra persona
    ])->assertCreated();
    $this->getJson('/admin/mascotas')->assertForbidden();

    $this->actingAs($this->admin)->getJson('/admin/mascotas')->assertOk()->assertJsonCount(2, 'mascotas')
        ->assertJsonPath('mascotas.0.nombre', 'Rocky')->assertJsonPath('mascotas.0.registrado_por', 'recepcion')
        ->assertJsonPath('mascotas.0.propietario', 'Dueño Prueba')->assertJsonPath('mascotas.1.registrado_por', null)
        ->assertJsonPath('propietarios.0.nombre', 'Dueño Prueba');
});

test('no se elimina una mascota con historial', function () {
    DB::table('mascota')->insert([['id_mascota' => 1, 'nombre' => 'Con historial'], ['id_mascota' => 2, 'nombre' => 'Sin historial']]);
    DB::table('receta')->insert(['id_mascota' => 1]);

    $this->actingAs($this->recepcion)->deleteJson('/api/mascotas/1')->assertConflict();
    $this->deleteJson('/api/mascotas/2')->assertOk();
    expect(DB::table('mascota')->pluck('id_mascota')->all())->toBe([1]);
});

test('Finanzas une los pagos de honorarios con los movimientos registrados', function () {
    $this->travelTo('2026-05-15 12:00:00');
    DB::table('pago_honorario')->insert(['id_honorario' => 7, 'monto' => 500, 'fecha_pago' => '2026-05-10 10:00:00']);
    $gasto = ['tipo' => 'gasto', 'fecha' => '2026-05-12', 'concepto' => 'Vacunas', 'categoria' => 'Medicamentos', 'monto' => 120.5];

    $this->actingAs($this->admin)->postJson('/admin/finanzas', $gasto)->assertCreated();
    $this->postJson('/admin/finanzas', ['fecha' => '2026-05-16'] + $gasto)->assertJsonValidationErrors('fecha');
    $this->postJson('/admin/finanzas', ['monto' => -5] + $gasto)->assertJsonValidationErrors('monto');

    $id = $this->getJson('/admin/finanzas?mes=2026-05')->assertOk()->assertJsonCount(2, 'movimientos')
        ->assertJsonPath('totales', ['ingresos' => 500, 'gastos' => 120.5, 'balance' => 379.5])
        ->assertJsonPath('movimientos.0.registrado_por', 'admin')->json('movimientos.0.id');
    $this->getJson('/admin/finanzas?mes=2026-04')->assertJsonCount(0, 'movimientos');
    $this->deleteJson("/admin/finanzas/$id")->assertOk();
    $this->getJson('/admin/finanzas?mes=2026-05')->assertJsonCount(1, 'movimientos');
});

test('el inventario registra productos y su stock nunca queda negativo', function () {
    $producto = ['nombre' => 'Vacuna triple', 'categoria' => 'Vacunas', 'stock' => 10, 'stock_minimo' => 3, 'precio' => 35];
    $this->actingAs($this->admin)->postJson('/admin/inventario', $producto)->assertCreated();
    $this->postJson('/admin/inventario', $producto)->assertJsonValidationErrors('nombre');
    $id = $this->getJson('/admin/inventario')->assertJsonCount(1)->json('0.id_producto');

    $this->patchJson("/admin/inventario/$id/stock", ['cantidad' => -11])->assertJsonValidationErrors('cantidad');
    $this->patchJson("/admin/inventario/$id/stock", ['cantidad' => -7])->assertOk();
    $this->putJson("/admin/inventario/$id", ['precio' => 40, 'stock' => 999] + $producto)->assertOk();
    $this->getJson('/admin/inventario')->assertJsonPath('0.stock', 3)->assertJsonPath('0.precio', 40);
    $this->get('/admin')->assertSee('Productos con stock bajo: 1');

    $this->patchJson("/admin/inventario/$id/estado", ['estado' => 'inactivo'])->assertOk();
    $this->get('/admin')->assertDontSee('Productos con stock bajo');
});

test('la configuración cambia el nombre y limita el horario de citas', function () {
    $this->withoutVite()->travelTo('2026-05-11 09:00:00'); // lunes
    DB::table('mascota')->insert(['id_mascota' => 1, 'nombre' => 'Rocky']);
    DB::table('profesional')->insert(['rfc' => 'RFC1', 'nombre' => 'Dra. Prueba']);
    $cita = ['id_mascota' => 1, 'rfc_profesional' => 'RFC1', 'tipo_cita' => 'Consulta', 'fecha' => '2026-05-12', 'horario' => '10:00', 'estado' => 'Programada'];

    // Sin configurar no hay restricciones
    $this->actingAs($this->admin)->postJson('/api/citas', ['fecha' => '2026-05-17', 'horario' => '23:00'] + $cita)->assertCreated();

    $config = ['nombre' => 'Patitas Felices', 'hora_apertura' => '09:00', 'hora_cierre' => '18:00', 'duracion_cita' => 30, 'dias_trabajo' => [1, 2, 3, 4, 5]];
    $this->putJson('/admin/configuracion', ['hora_cierre' => '08:00'] + $config)->assertJsonValidationErrors('hora_cierre');
    $this->putJson('/admin/configuracion', $config)->assertOk();

    $this->postJson('/api/citas', $cita)->assertCreated();
    $this->postJson('/api/citas', ['horario' => '10:20'] + $cita)->assertUnprocessable(); // se solapa
    $this->postJson('/api/citas', ['horario' => '10:30'] + $cita)->assertCreated();
    $this->postJson('/api/citas', ['horario' => '18:00'] + $cita)->assertUnprocessable();
    $this->postJson('/api/citas', ['fecha' => '2026-05-16'] + $cita)->assertUnprocessable(); // sábado
    $this->postJson('/api/citas', ['fecha' => '2026-05-16', 'tipo_cita' => 'Urgencia'] + $cita)->assertCreated();

    $this->get('/admin')->assertSee('Patitas Felices');
    auth()->logout();
    $this->get('/login')->assertSee('Patitas Felices');
});

test('todos los reportes se descargan en Excel', function (string $reporte) {
    DB::table('mascota')->insert(['id_mascota' => 1, 'nombre' => 'Rocky & Co', 'registrado_por' => $this->recepcion->id_usuario]);
    DB::table('profesional')->insert(['rfc' => 'RFC1', 'nombre' => 'Dra. Prueba']);
    DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'RFC1', 'tipo_cita' => 'Cirugía', 'tarifa' => 750.5, 'fecha' => '2026-05-10', 'horario' => '10:00:00', 'estado' => 'Completada']);
    DB::table('pago_honorario')->insert(['id_honorario' => 1, 'monto' => 750.5, 'fecha_pago' => '2026-05-10 10:00:00']);
    DB::table('producto')->insert(['nombre' => 'Vacuna', 'categoria' => 'Vacunas', 'stock' => 5, 'precio' => 10]);

    $url = "/admin/reportes/$reporte?desde=2026-05-01&hasta=2026-05-31";
    $archivo = $this->actingAs($this->admin)->get($url)->assertOk()->assertDownload()->baseResponse->getFile()->getPathname();
    $zip = new ZipArchive;
    $zip->open($archivo);
    $hoja = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
    $zip->close();
    expect(count($hoja->sheetData->row))->toBeGreaterThan(1);

    $this->getJson("/admin/reportes/$reporte?desde=2026-05-31&hasta=2026-05-01")->assertJsonValidationErrors('hasta');
    $this->actingAs($this->recepcion)->get($url)->assertForbidden();
})->with(['consultas', 'procedimientos', 'financiero', 'medicos', 'inventario', 'usuarios', 'mascotas'])
    ->skip(! class_exists(ZipArchive::class), 'Falta la extensión zip');

test('el buscador encuentra citas', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño']);
    DB::table('mascota')->insert(['id_mascota' => 1, 'id_propietario' => 1, 'nombre' => 'Rocky']);
    DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'R', 'tipo_cita' => 'Consulta', 'fecha' => '2026-05-10', 'horario' => '10:00:00', 'estado' => 'Programada']);

    $modulos = $this->actingAs($this->admin)->getJson('/recepcion/buscar?q=Rocky')->assertOk()->json('grupos.*.modulo');
    expect($modulos)->toContain('Mascotas', 'Citas');
});

test('abrir /logout directamente lleva al login', function () {
    $this->get('/logout')->assertRedirect('/login');
});

test('el administrador gestiona mascotas sin salir del panel', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño', 'telefono' => '555', 'correo_electronico' => 'dueno@example.com']);
    $datos = ['nombre' => 'Nube', 'especie' => 'gato', 'raza' => 'Siamés', 'sexo' => '', 'edad' => 3, 'peso' => 4.5, 'estado' => 'activo', 'id_propietario' => 1, 'historial_medico' => 'Alergia'];

    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertDontSee('/recepcion/mascotas');
    $this->postJson('/admin/mascotas', $datos)->assertCreated();
    $id = DB::table('mascota')->value('id_mascota');
    DB::table('cita')->insert(['id_mascota' => $id, 'rfc_profesional' => 'R', 'fecha' => '2026-05-10', 'horario' => '10:00:00', 'estado' => 'Completada']);

    $this->getJson("/admin/mascotas/$id")->assertOk()->assertJson([
        'id_mascota' => $id, 'edad' => 3, 'sexo' => null, 'historial_medico' => 'Alergia', 'registrada_por' => 'admin',
        'ultima_visita' => '2026-05-10', 'total_citas' => 1, 'propietario' => ['telefono' => '555', 'correo' => 'dueno@example.com'],
    ]);

    // Recepción no envía el historial: editar desde allí no debe borrarlo
    unset($datos['historial_medico']);
    $this->putJson("/api/mascotas/$id", ['nombre' => 'Nube Dos', 'estado' => 'inactivo'] + $datos)->assertOk();
    $this->assertDatabaseHas('mascota', ['nombre' => 'Nube Dos', 'estado' => 0, 'historial_medico' => 'Alergia', 'registrado_por' => $this->admin->id_usuario]);

    $this->deleteJson("/admin/mascotas/$id")->assertConflict();
    DB::table('cita')->delete();
    $this->deleteJson("/admin/mascotas/$id")->assertOk();
    $this->putJson("/admin/mascotas/$id", $datos)->assertNotFound();
    $this->getJson("/admin/mascotas/$id")->assertNotFound();

    $this->actingAs($this->recepcion)->postJson('/admin/mascotas', $datos)->assertForbidden();
});

test('las rutas de recepción de mascotas funcionan', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño']);
    DB::table('mascota')->insert(['id_mascota' => 1, 'id_propietario' => 1, 'nombre' => 'Rocky']);

    $this->actingAs($this->recepcion)->get('/recepcion/mascotas')->assertOk()->assertSee('Rocky');
    $this->getJson('/recepcion/mascotas/buscar?q=Rocky')->assertOk()->assertJsonPath('0.nombre', 'Rocky');
    $this->getJson('/recepcion/mascotas/1')->assertOk();
    $this->get('/recepcion/mascotas/exportar/excel')->assertOk()->assertDownload();
    $this->get('/recepcion/mascotas/crear')->assertNotFound();
});

test('una receta solo está por vencer durante sus últimos tres días', function (?int $dias, string $estado) {
    $controlador = new \App\Http\Controllers\Receta\RecetaController;
    $fecha = $dias === null ? null : today()->addDays($dias)->toDateString();
    expect((fn () => $this->calcularEstado($fecha))->call($controlador))->toBe($estado);
})->with([[null, 'expirada'], [-1, 'expirada'], [0, 'por_vencer'], [3, 'por_vencer'], [4, 'activa'], [200, 'activa']]);

function datosClinicos(): void
{
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Ana']);
    DB::table('mascota')->insert([
        ['id_mascota' => 1, 'id_propietario' => 1, 'nombre' => 'Rocky'],
        ['id_mascota' => 2, 'id_propietario' => 1, 'nombre' => 'Luna'],
    ]);
    DB::table('profesional')->insert([
        ['rfc' => 'RFC1', 'nombre' => 'Dra. Prueba', 'activo' => 1],
        ['rfc' => 'RFC2', 'nombre' => 'Dr. Inactivo', 'activo' => 0],
    ]);
}

test('los errores de una cita llegan en el campo que los causa', function () {
    datosClinicos();
    $this->travelTo('2026-05-11 09:00:00'); // lunes
    $this->actingAs($this->admin)->putJson('/admin/configuracion', [
        'nombre' => 'Clínica', 'hora_apertura' => '09:00', 'hora_cierre' => '18:00', 'dias_trabajo' => [1, 2, 3, 4, 5],
    ])->assertOk();
    $cita = ['id_mascota' => 1, 'rfc_profesional' => 'RFC1', 'tipo_cita' => 'Consulta', 'fecha' => '2026-05-12', 'horario' => '10:00', 'estado' => 'Programada'];

    $this->postJson('/admin/citas', ['horario' => '20:00'] + $cita)->assertOnlyJsonValidationErrors('horario');
    $this->postJson('/admin/citas', ['fecha' => '2026-05-17'] + $cita)->assertOnlyJsonValidationErrors('fecha');
    $this->postJson('/admin/citas', ['rfc_profesional' => 'RFC2'] + $cita)->assertOnlyJsonValidationErrors('rfc_profesional');
    $id = $this->postJson('/admin/citas', $cita)->assertCreated()->json('data.id_cita');

    // Una cancelada libera el hueco, y no vuelve si otra cita lo ocupa
    $this->patchJson("/admin/citas/$id/estado", ['estado' => 'Cancelada'])->assertOk();
    $this->postJson('/admin/citas', $cita)->assertCreated();
    $this->patchJson("/admin/citas/$id/estado", ['estado' => 'Programada'])->assertJsonValidationErrors('horario');

    $this->get('/admin/citas')->assertOk()->assertSee('"hora_apertura":"09:00"', false);
});

test('una receta conserva todos sus medicamentos e instrucciones', function () {
    datosClinicos();
    $medicamento = ['dosis' => '1', 'frecuencia' => 'Cada 8 h', 'duracion' => '3 días', 'instrucciones' => ''];
    $receta = [
        'mascota_id' => 1, 'medico_id' => 'RFC1', 'diagnostico' => 'Gastritis',
        'fecha_emision' => now()->toDateString(), 'fecha_vencimiento' => now()->addWeek()->toDateString(),
        'instrucciones' => 'Con alimento',
        'medicamentos' => [['nombre' => 'A'] + $medicamento, ['nombre' => 'B'] + $medicamento],
    ];
    $this->actingAs($this->admin)->postJson('/api/recetas', ['medico_id' => 'RFC2'] + $receta)->assertJsonValidationErrors('medico_id');
    $id = $this->postJson('/api/recetas', $receta)->assertCreated()->json('data.recetas.0.id_receta');

    $this->getJson("/api/recetas/$id")->assertOk()
        ->assertJsonCount(2, 'medicamentos')
        ->assertJsonPath('instrucciones', 'Con alimento');
});

test('una mascota no se hospitaliza dos veces a la vez', function () {
    datosClinicos();
    $datos = ['id_mascota' => 1, 'fecha_ingreso' => now()->format('Y-m-d\TH:i'), 'estado' => 'Internado', 'observaciones' => 'x'];
    $this->actingAs($this->admin)->postJson('/admin/hospitalizaciones', $datos)->assertOk();
    $this->postJson('/admin/hospitalizaciones', $datos)->assertJsonValidationErrors('id_mascota');

    $this->putJson('/admin/hospitalizaciones/1', ['estado' => 'Alta', 'nuevo_comentario' => 'Recuperada'])->assertOk();
    expect(DB::table('hospitalizacion')->value('fecha_egreso'))->not->toBeNull();
    $this->putJson('/admin/hospitalizaciones/99', ['estado' => 'Alta', 'nuevo_comentario' => 'x'])->assertNotFound();
});

test('los pagos cuadran con el total y ver el PDF no modifica nada', function () {
    datosClinicos();
    $honorario = ['id_mascota' => 1, 'fecha_ingreso' => now()->toDateString(), 'detalles' => [
        ['concepto' => 'Consulta', 'cantidad' => 2, 'precio_unitario' => '100.10'],
        ['concepto' => 'Vacuna', 'cantidad' => 1, 'precio_unitario' => '50'],
    ]];
    $id = $this->actingAs($this->admin)->postJson('/admin/honorarios', $honorario)->assertOk()->json('id_honorario');

    $this->postJson("/admin/honorarios/$id/pago", ['monto' => 999, 'tipo_pago' => 'Efectivo'])->assertJsonValidationErrors('monto');
    $this->postJson("/admin/honorarios/$id/pago", ['monto' => 220, 'tipo_pago' => 'Efectivo'])->assertOk()->assertJsonPath('data.nuevo_estado', 'Parcial');
    $this->putJson("/admin/honorarios/$id", ['detalles' => [$honorario['detalles'][1]]] + $honorario)->assertJsonValidationErrors('detalles');

    // Un registro antiguo cuyo subtotal no coincide con sus conceptos
    DB::table('honorario')->update(['subtotal' => 2500]);
    $antes = DB::table('honorario')->first();
    $this->get("/admin/honorarios/$id/pdf")->assertOk();
    $this->get("/admin/honorarios/$id")->assertOk();
    expect(DB::table('honorario')->first())->toEqual($antes);
});

test('desmarcar «activo» desactiva al profesional', function () {
    datosClinicos();
    $this->actingAs($this->admin)->putJson('/admin/profesionales/RFC1', [
        'nombre' => 'Dra. Prueba', 'correo' => 'dra@example.com', 'especialidades' => ['Cirugía'], 'turno' => 'Matutino',
    ])->assertOk();
    expect((bool) DB::table('profesional')->where('rfc', 'RFC1')->value('activo'))->toBeFalse();
});

test('dos familiares comparten nombre y dirección, y una mascota puede pasar de 15 años', function () {
    $datos = ['nombre' => 'Ana López', 'telefono' => '5511111111', 'direccion' => 'Calle Uno 123', 'correo_electronico' => 'ana@example.com'];
    $id = $this->actingAs($this->admin)->postJson('/admin/propietarios', $datos)->assertCreated()->json('propietario.id_propietario');
    $this->postJson('/admin/propietarios', $datos)->assertOnlyJsonValidationErrors(['telefono', 'correo_electronico']);
    $this->postJson('/admin/propietarios', ['telefono' => '5522222222', 'correo_electronico' => 'ana2@example.com'] + $datos)->assertCreated();

    $mascota = ['nombre' => 'Misu', 'especie' => 'gato', 'raza' => 'Mestizo', 'edad' => 19, 'sexo' => 'hembra', 'estado' => '1', 'id_propietario' => $id];
    $this->postJson('/admin/mascotas', $mascota)->assertCreated();
    $this->postJson('/admin/mascotas', ['edad' => 51] + $mascota)->assertJsonValidationErrors('edad');
});

test('el historial no cuenta como visita una cita futura ni cancelada', function () {
    DB::table('mascota')->insert(['nombre' => 'Max', 'especie' => 'Perro']);
    foreach (['2026-01-10' => 'Completada', '2026-02-10' => 'Cancelada', '2030-01-10' => 'Programada'] as $fecha => $estado) {
        DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'X', 'fecha' => $fecha, 'horario' => '10:00', 'estado' => $estado]);
    }

    $this->actingAs($this->admin)->get('/admin/expedientes')->assertOk()
        ->assertSee('10/01/2026')->assertDontSee('10/02/2026')->assertDontSee('10/01/2030');
});

test('el historial se abre aunque la mascota solo tenga hospitalizaciones', function () {
    DB::table('mascota')->insert(['nombre' => 'Luna', 'especie' => 'Gato']);
    DB::table('hospitalizacion')->insert(['id_mascota' => 1, 'fecha_ingreso' => '2026-01-10 10:00:00', 'estado' => 'Alta']);

    $this->actingAs($this->admin)->getJson('/api/expedientes/1/historial')
        ->assertOk()->assertJsonCount(1, 'timeline')->assertJsonPath('timeline.0.tipo', 'hospitalizacion');
});

test('el calendario muestra la semana pedida con sus citas', function () {
    $this->travelTo('2026-05-13 09:00:00');
    datosClinicos();
    DB::table('cita')->delete();
    foreach (['2026-05-12' => 'Programada', '2026-05-14' => 'Cancelada', '2026-05-20' => 'Programada'] as $fecha => $estado) {
        DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'RFC1', 'tipo_cita' => 'Consulta', 'fecha' => $fecha, 'horario' => '10:30:00', 'estado' => $estado]);
    }

    $semana = fn ($url) => $this->get($url)->assertOk()->viewData('citas')->keys()->all();
    $this->actingAs($this->recepcion);
    expect($semana('/recepcion/citas/calendario'))->toBe(['2026-05-12 10'])
        ->and($semana('/recepcion/citas/calendario?semana=2026-05-20'))->toBe(['2026-05-20 10']);
    $this->actingAs($this->admin)->get('/admin/citas/calendario')->assertOk()->assertSee('/admin/citas?nueva=1', false)->assertDontSee('/recepcion/citas', false);
});

test('el expediente reúne consultas, recetas y hospitalizaciones', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño']);
    DB::table('mascota')->insert(['id_mascota' => 1, 'id_propietario' => 1, 'nombre' => 'Rocky', 'especie' => 'Perro']);
    foreach (['2026-01-10' => 11.5, '2026-02-10' => 12.25] as $fecha => $peso) {
        DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'R', 'tipo_cita' => 'Consulta', 'fecha' => $fecha, 'horario' => '10:00:00', 'estado' => 'Completada', 'peso_mascota' => $peso]);
    }
    DB::table('receta')->insert(['id_mascota' => 1, 'medicamento' => 'Amoxicilina', 'fecha' => '2026-03-01']);
    DB::table('hospitalizacion')->insert(['id_mascota' => 1, 'fecha_ingreso' => '2026-04-01 10:00:00', 'estado' => 'Alta']);

    foreach ([[$this->admin, 'admin'], [$this->recepcion, 'recepcion']] as [$usuario, $prefijo]) {
        $vista = $this->actingAs($usuario)->get("/$prefijo/expedientes/1")->assertOk()->assertSee('12.25 kg');
        expect($vista->viewData('eventos')->pluck('tipo')->all())->toBe(['hospitalizacion', 'receta', 'consulta', 'consulta'])
            ->and($vista->viewData('pesos')->pluck('valor')->all())->toBe([11.5, 12.25]);
        $this->get("/$prefijo/expedientes/99")->assertNotFound();
    }
});

test('el detalle de hospitalización ordena la bitácora de lo más reciente a lo más antiguo', function () {
    DB::table('propietario')->insert(['id_propietario' => 1, 'nombre' => 'Dueño']);
    DB::table('mascota')->insert(['id_mascota' => 1, 'id_propietario' => 1, 'nombre' => 'Rocky', 'especie' => 'Perro']);
    DB::table('hospitalizacion')->insert(['id_mascota' => 1, 'fecha_ingreso' => '2026-04-01 10:00:00', 'estado' => 'Internado', 'observaciones' => 'Llega con fiebre']);

    $this->actingAs($this->recepcion)->putJson('/recepcion/hospitalizaciones/1', ['estado' => 'Internado', 'nuevo_comentario' => '[02/04/2026 09:00] Internado: Come mejor'])->assertOk();
    $this->putJson('/recepcion/hospitalizaciones/1', ['estado' => 'Alta', 'nuevo_comentario' => '[03/04/2026 12:30] Internado → Alta: Se va a casa', 'fecha_egreso' => now()->format('Y-m-d H:i:s')])->assertOk();

    $notas = $this->get('/recepcion/hospitalizaciones/1')->assertOk()->viewData('bitacora');
    expect(array_column($notas, 'texto'))->toBe(['Se va a casa', 'Come mejor', 'Llega con fiebre'])
        ->and(array_column($notas, 'tipo'))->toBe(['estado', 'nota', 'estado']);
    $this->get('/recepcion/hospitalizaciones/reporte-diario')->assertOk();
});

test('las cifras de los reportes salen de los registros del período', function () {
    foreach ([['2026-05-11', 'Consulta', 'Completada'], ['2026-05-11', 'Urgencia', 'Programada'], ['2026-05-12', 'Consulta', 'Cancelada'], ['2026-06-01', 'Consulta', 'Completada']] as [$fecha, $tipo, $estado]) {
        DB::table('cita')->insert(['id_mascota' => 1, 'rfc_profesional' => 'R', 'tipo_cita' => $tipo, 'fecha' => $fecha, 'horario' => '10:00:00', 'estado' => $estado]);
    }
    DB::table('pago_honorario')->insert(['id_honorario' => 1, 'monto' => 750.5, 'fecha_pago' => '2026-05-10 10:00:00']);
    DB::table('producto')->insert(['nombre' => 'Vacuna', 'categoria' => 'Vacunas', 'stock' => 2, 'stock_minimo' => 5, 'precio' => 10]);

    $url = '/admin/reportes/resumen?desde=2026-05-01&hasta=2026-05-31';
    $this->actingAs($this->admin)->getJson($url)->assertOk()
        ->assertJsonPath('consultas.total', 2)
        ->assertJsonPath('consultas.dias.0', ['dia' => 'Lun', 'general' => 1, 'urgencias' => 1])
        ->assertJsonPath('finanzas.ingresos', 750.5)
        ->assertJsonPath('finanzas.meses.4.ingresos', 750.5)
        ->assertJsonPath('inventario.alertas', 1)
        ->assertJsonPath('procedimientos', ['Consulta' => 1]);
    $this->actingAs($this->recepcion)->getJson($url)->assertForbidden();
});
