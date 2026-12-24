<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('ninguna ruta de la API responde sin sesión', function () {
    $rutas = collect(Route::getRoutes())->filter(fn ($r) => str_starts_with($r->uri(), 'api/'));
    expect($rutas)->not->toBeEmpty();

    foreach ($rutas as $ruta) {
        $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $ruta->uri());
        $metodo = $ruta->methods()[0];
        expect($this->json($metodo, $uri)->status())->toBe(401, "$metodo $uri");
    }
});

test('solo un administrador accede a los usuarios de la API', function (string $rol, int $estado) {
    $usuario = new User(['tipo_permiso' => $rol]);
    $usuario->id_usuario = 1;

    $this->actingAs($usuario)->getJson('/api/usuarios')->assertStatus($estado);
})->with([
    ['recepcionista', 403],
    ['medico', 403],
    ['administrador', 200],
]);
