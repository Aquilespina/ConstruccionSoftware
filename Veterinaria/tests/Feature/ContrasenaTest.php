<?php

use App\Mail\EnlaceContrasena;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->withoutVite();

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
    (require database_path('migrations/panel/2026_12_30_000000_create_password_reset_tokens_table.php'))->up();

    $crear = fn (string $nombre, string $rol, string $estado = 'activo') => User::create([
        'correo_electronico' => "$nombre@example.com",
        'nombre_usuario' => $nombre,
        'password' => 'clave-original',
        'tipo_permiso' => $rol,
        'estado' => $estado,
    ]);
    $this->admin = $crear('admin', 'administrador');
    $this->persona = $crear('persona', 'recepcionista');
    $this->inactiva = $crear('inactiva', 'recepcionista', 'inactivo');
    config(['app.url' => 'https://clinica.test']);
});

function pedirEnlace($test, array $datos = [])
{
    return $test->actingAs($test->admin)->postJson("/usuarios/{$test->persona->id_usuario}/enlace-contrasena", $datos);
}

function usarEnlace($test, string $enlace, string $clave = 'clave-elegida', ?string $repetida = null)
{
    parse_str(parse_url($enlace, PHP_URL_QUERY), $consulta);

    return $test->post('/contrasena/restablecer', [
        'token' => basename(parse_url($enlace, PHP_URL_PATH)),
        'correo_electronico' => $consulta['correo'],
        'password' => $clave,
        'password_confirmation' => $repetida ?? $clave,
    ]);
}

test('el enlace permite elegir la contraseña una sola vez', function () {
    Mail::fake();
    $enlace = pedirEnlace($this)->assertOk()->assertJson(['enviado' => false])->json('enlace');
    Mail::assertNothingSent();

    $this->get($enlace)->assertOk()->assertSee('persona@example.com')->assertSee('Guardar contraseña');
    usarEnlace($this, $enlace, 'corta')->assertSessionHasErrors('password');
    usarEnlace($this, $enlace, 'clave-elegida', 'otra-distinta')->assertSessionHasErrors('password');
    usarEnlace($this, $enlace)->assertRedirect('/login')->assertSessionHas('status');
    $this->assertGuest();
    expect(Hash::check('clave-elegida', $this->persona->fresh()->password))->toBeTrue();

    usarEnlace($this, $enlace, 'otra-contrasena')->assertSessionHasErrors('token');
    expect(Hash::check('clave-elegida', $this->persona->fresh()->password))->toBeTrue();
    $this->get($enlace)->assertSee('ya se usó')->assertDontSee('Guardar contraseña');
});

test('el enlace caduca a las 24 horas y uno nuevo anula el anterior', function () {
    $viejo = pedirEnlace($this)->json('enlace');
    $nuevo = pedirEnlace($this)->json('enlace');
    $this->get($viejo)->assertDontSee('Guardar contraseña');
    $this->get($nuevo)->assertSee('Guardar contraseña');

    $this->travel(25)->hours();
    usarEnlace($this, $nuevo)->assertSessionHasErrors('token');
    expect(Hash::check('clave-original', $this->persona->fresh()->password))->toBeTrue();
});

test('el enlace no sirve si la cuenta se desactiva o cambia de correo', function () {
    $enlace = pedirEnlace($this)->json('enlace');
    $this->persona->update(['estado' => 'inactivo']);
    usarEnlace($this, $enlace)->assertSessionHasErrors('token');
    $this->persona->update(['estado' => 'activo']);

    $this->actingAs($this->admin)->putJson("/usuarios/{$this->persona->id_usuario}", [
        'correo_electronico' => 'otra@example.com', 'nombre_usuario' => 'persona', 'tipo_permiso' => 'recepcionista', 'estado' => 'activo',
    ])->assertOk();
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('el administrador envía el enlace por correo', function () {
    Mail::fake();
    pedirEnlace($this, ['enviar' => 1])->assertOk()->assertJson(['enviado' => true])->assertJsonMissingPath('enlace');
    Mail::assertSent(EnlaceContrasena::class, fn ($correo) => $correo->hasTo('persona@example.com')
        && str_starts_with($correo->enlace, 'https://clinica.test/contrasena/restablecer/'));
});

test('solo el administrador crea enlaces y solo de cuentas activas', function () {
    $this->actingAs($this->persona)->postJson("/usuarios/{$this->admin->id_usuario}/enlace-contrasena")->assertForbidden();
    $this->actingAs($this->admin)->postJson("/usuarios/{$this->inactiva->id_usuario}/enlace-contrasena")->assertUnprocessable();
    $this->assertDatabaseCount('password_reset_tokens', 0);
});

test('un usuario puede crearse sin contraseña', function () {
    $datos = ['correo_electronico' => 'nueva@example.com', 'nombre_usuario' => 'nueva', 'tipo_permiso' => 'medico', 'estado' => 'activo'];
    $this->actingAs($this->admin)->postJson('/usuarios', $datos + ['password' => '', 'password_confirmation' => 'solo-aqui'])->assertJsonValidationErrors('password');
    $this->postJson('/usuarios', $datos + ['password' => '', 'password_confirmation' => ''])->assertCreated();
    expect(User::firstWhere('nombre_usuario', 'nueva')->password)->toStartWith('$2y$');
});

test('¿Olvidaste tu contraseña? responde igual exista o no la cuenta', function () {
    Mail::fake();
    $mensajes = [];
    foreach (['persona', 'inactiva', 'nadie'] as $nombre) {
        $mensajes[] = $this->from('/contrasena/olvidada')->withHeader('X-Forwarded-Host', 'sitio-falso.test')
            ->post('/contrasena/olvidada', ['correo_electronico' => "$nombre@example.com"])->assertSessionHasNoErrors()->getSession()->get('status');
    }
    expect(array_unique($mensajes))->toHaveCount(1);
    Mail::assertSent(EnlaceContrasena::class, 1);
    Mail::assertSent(EnlaceContrasena::class, fn ($correo) => $correo->hasTo('persona@example.com') && str_starts_with($correo->enlace, 'https://clinica.test/'));
});

test('demasiadas solicitudes seguidas se frenan', function () {
    Mail::fake();
    foreach (range(1, 6) as $i) {
        $this->post('/contrasena/olvidada', ['correo_electronico' => "n$i@example.com"])->assertSessionHasNoErrors();
    }
    $this->post('/contrasena/olvidada', ['correo_electronico' => 'n7@example.com'])->assertSessionHasErrors('correo_electronico');
});

test('Apps Script recibe el correo y un fallo devuelve el enlace para copiarlo', function () {
    config(['mail.default' => 'apps_script', 'services.apps_script' => ['url' => 'https://script.test/exec', 'clave' => 'secreta']]);
    Http::fakeSequence()->push(['ok' => true])->push(['ok' => false, 'error' => 'clave incorrecta'])->push('<html>Iniciar sesión</html>');

    pedirEnlace($this, ['enviar' => 1])->assertJson(['enviado' => true]);
    Http::assertSent(fn ($p) => $p['clave'] === 'secreta' && $p['para'] === 'persona@example.com'
        && str_contains($p['html'], '/contrasena/restablecer/') && str_contains($p['texto'], '/contrasena/restablecer/'));

    foreach ([1, 2] as $_) {
        $enlace = pedirEnlace($this, ['enviar' => 1])->assertOk()->assertJson(['enviado' => false])->json('enlace');
        $this->get($enlace)->assertSee('Guardar contraseña');
    }
});

test('sin correo configurado no se ofrece enviar', function () {
    config(['mail.default' => 'log']);
    $this->get('/login')->assertDontSee('¿Olvidaste tu contraseña?');
    pedirEnlace($this, ['enviar' => 1])->assertUnprocessable();
    pedirEnlace($this)->assertOk()->assertJsonStructure(['enlace']);

    config(['mail.default' => 'array']);
    auth()->logout();
    $this->get('/login')->assertSee('¿Olvidaste tu contraseña?');
});

test('la dirección del script copiada con varias cuentas de Google abiertas también sirve', function () {
    Http::fake(['*' => Http::response(['ok' => true])]);
    (new App\Mail\AppsScriptTransport('https://script.google.com/macros/u/3/s/abc/exec', 'secreta'))->send(
        (new Symfony\Component\Mime\Email)->from('a@example.com')->to('b@example.com')->subject('Hola')->text('Hola')
    );
    Http::assertSent(fn ($peticion) => $peticion->url() === 'https://script.google.com/macros/s/abc/exec');
});
