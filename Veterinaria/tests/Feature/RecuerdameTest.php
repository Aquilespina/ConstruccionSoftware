<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
    DB::table('usuario')->insert([
        'correo_electronico' => 'recepcion@example.com',
        'nombre_usuario' => 'Recepción',
        'password' => Hash::make('clave-de-prueba'),
        'tipo_permiso' => 'recepcionista',
        'estado' => 1,
    ]);
});

function entrar($test, array $extra = [])
{
    return $test->post('/login', [
        'correo_electronico' => 'recepcion@example.com',
        'password' => 'clave-de-prueba',
    ] + $extra);
}

test('con Recuérdame se vuelve a entrar sin la sesión anterior', function () {
    $cookie = Auth::guard()->getRecallerName();
    $valor = entrar($this, ['remember' => '1'])->assertRedirect(route('recepcion.home'))->getCookie($cookie)->getValue();

    // Simula cerrar el navegador: se pierde la sesión y solo queda la cookie.
    $this->flushSession();
    Auth::forgetGuards();

    $this->withCookie($cookie, $valor)->get('/login')->assertRedirect(route('recepcion.home'));
});

test('sin Recuérdame no se guarda la cookie', function () {
    entrar($this)->assertCookieMissing(Auth::guard()->getRecallerName());
});

test('tras cerrar sesión el login conserva el correo solo con Recuérdame', function () {
    $correo = entrar($this, ['remember' => '1'])->getCookie('correo_recordado')->getValue();
    Cookie::flushQueuedCookies(); // en las pruebas la cola sobrevive entre peticiones
    $this->post('/logout')->assertCookieMissing('correo_recordado');

    $this->withCookie('correo_recordado', $correo)->get('/login')
        ->assertOk()
        ->assertSee('value="recepcion@example.com"', false)
        ->assertSee('checked', false);

    entrar($this)->assertCookieExpired('correo_recordado');
});

test('al fallar la contraseña la casilla Recuérdame sigue como se dejó', function () {
    $fallar = fn (array $extra) => $this->from('/login')->followingRedirects()
        ->post('/login', ['correo_electronico' => 'recepcion@example.com', 'password' => 'incorrecta'] + $extra);

    expect($fallar(['remember' => '1'])->getContent())->toMatch('/name="remember" value="1"\s+checked/');
    expect($this->withCookie('correo_recordado', 'recepcion@example.com')->from('/login')->followingRedirects()
        ->post('/login', ['correo_electronico' => 'recepcion@example.com', 'password' => 'incorrecta'])->getContent())
        ->not->toMatch('/name="remember" value="1"\s+checked/');
});
